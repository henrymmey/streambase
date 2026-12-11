<?php

declare(strict_types=1);

namespace Streambase\Tests;

use PHPUnit\Framework\TestCase;
use Streambase\Controllers\AdminController;
use Streambase\Database\Database;
use Streambase\Database\Migrator;
use Streambase\Repositories\SettingsRepository;
use Streambase\Services\LogoStorage;
use Streambase\Services\MediaMTXStatusService;
use Streambase\Support\Csrf;
use Streambase\Support\SessionManager;

final class AdminControllerTest extends TestCase
{
    private string $databasePath;
    private string $uploadDirectory;
    private string $temporaryUpload;
    private SettingsRepository $settings;
    private SessionManager $sessions;
    private Csrf $csrf;
    private AdminController $controller;

    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $_SESSION = [];
        $_POST = [];
        $_FILES = [];
        $this->databasePath = sys_get_temp_dir() . '/streambase-admin-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->uploadDirectory = sys_get_temp_dir() . '/streambase-logos-' . bin2hex(random_bytes(6));
        $pdo = Database::connect($this->databasePath);
        (new Migrator($pdo))->migrate(dirname(__DIR__) . '/database/migrations');
        $this->settings = new SettingsRepository($pdo);
        $this->sessions = new SessionManager(false);
        $this->sessions->start();
        $_SESSION = [];
        $this->csrf = new Csrf($this->sessions);
        $this->controller = new AdminController(
            $this->settings,
            $this->sessions,
            $this->csrf,
            new LogoStorage($this->uploadDirectory),
            new MediaMTXStatusService(
                'http://mediamtx:9997',
                static fn(string $url): string => '{"items":[]}'
            ),
            'https://event.example',
        );
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $_SESSION = [];
        $_POST = [];
        $_FILES = [];
        if (isset($this->temporaryUpload) && is_file($this->temporaryUpload)) {
            unlink($this->temporaryUpload);
        }
        foreach (glob($this->uploadDirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        if (is_dir($this->uploadDirectory)) {
            rmdir($this->uploadDirectory);
        }
        @unlink($this->databasePath);
    }

    public function testAdminSettingsAreAuthenticatedValidatedAndPasswordsAreHashed(): void
    {
        $_POST = $this->settingsPost('Updated <Event>', 'Doors open & welcome.', 'password', 'shared-viewer-password');
        $this->controller->updateSettings();
        self::assertSame(303, http_response_code());
        self::assertSame('', $this->settings->get('event_title'));

        $this->sessions->authenticateAdmin();
        $_POST = $this->settingsPost('Updated <Event>', 'Doors open & welcome.', 'password', 'shared-viewer-password');
        $this->controller->updateSettings();

        self::assertSame(303, http_response_code());
        self::assertSame('Updated <Event>', $this->settings->get('event_title'));
        self::assertSame('password', $this->settings->get('viewer_access_mode'));
        $hash = $this->settings->get('viewer_password_hash');
        self::assertNotSame('shared-viewer-password', $hash);
        self::assertTrue(password_verify('shared-viewer-password', $hash));

        $html = $this->controller->dashboard();
        self::assertStringContainsString('Updated &lt;Event&gt;', $html);
        self::assertStringContainsString('Doors open &amp; welcome.', $html);
        self::assertStringContainsString('rtmp://event.example:1935/live', $html);
        self::assertStringNotContainsString('shared-viewer-password', $html);
        self::assertStringNotContainsString('MTX_PUBLISH_PASSWORD', $html);
        self::assertStringNotContainsString('replace-with-a-unique-publishing-secret', $html);

        $_POST = $this->settingsPost('Updated <Event>', 'Doors open & welcome.', 'public', '');
        $this->controller->updateSettings();
        self::assertSame('public', $this->settings->get('viewer_access_mode'));
        self::assertSame($hash, $this->settings->get('viewer_password_hash'));
    }

    public function testAdminDashboardDoesNotExposeInstructionsBeforeAuthentication(): void
    {
        $html = $this->controller->dashboard();

        self::assertSame(303, http_response_code());
        self::assertSame('', $html);
    }

    public function testAdminDashboardReportsUnknownStatusWhenMediaMtxIsUnavailable(): void
    {
        $this->sessions->authenticateAdmin();
        $controller = new AdminController(
            $this->settings,
            $this->sessions,
            $this->csrf,
            new LogoStorage($this->uploadDirectory),
            new MediaMTXStatusService(
                'http://mediamtx:9997',
                static fn(string $url): false => false
            ),
            'https://event.example',
        );

        $html = $controller->dashboard();

        self::assertStringContainsString('MediaMTX status: <strong>Unknown</strong>', $html);
    }

    public function testSettingsRejectInvalidCsrfAndPasswordModeWithoutPassword(): void
    {
        $this->sessions->authenticateAdmin();
        $_POST = $this->settingsPost('Should not save', '', 'public', '');
        $_POST['csrf_token'] = 'invalid';
        $this->controller->updateSettings();
        self::assertSame(403, http_response_code());
        self::assertSame('', $this->settings->get('event_title'));

        $_POST = $this->settingsPost('Should not save', '', 'password', '');
        $this->controller->updateSettings();
        self::assertSame(422, http_response_code());
        self::assertSame('', $this->settings->get('event_title'));
    }

    public function testChangingViewerPasswordThroughAdminRevokesExistingViewerSession(): void
    {
        $this->sessions->authenticateAdmin();
        $oldHash = password_hash('old-viewer-password', PASSWORD_DEFAULT);
        $this->settings->setMany([
            'viewer_access_mode' => 'password',
            'viewer_password_hash' => $oldHash,
        ]);
        $this->sessions->unlockViewer($oldHash);
        self::assertTrue($this->sessions->isViewerAuthenticated($oldHash));

        $_POST = $this->settingsPost('', '', 'password', 'new-viewer-password');
        $this->controller->updateSettings();
        $newHash = $this->settings->get('viewer_password_hash');

        self::assertNotSame($oldHash, $newHash);
        self::assertFalse($this->sessions->isViewerAuthenticated($newHash));
    }

    public function testValidLogoIsCanonicalizedAndReplacesPreviousFile(): void
    {
        $this->sessions->authenticateAdmin();
        $this->makePngUpload();
        $oldLogo = str_repeat('a', 32) . '.png';
        mkdir($this->uploadDirectory, 0755, true);
        file_put_contents($this->uploadDirectory . DIRECTORY_SEPARATOR . $oldLogo, 'old logo');
        $this->settings->set('event_logo_path', $oldLogo);

        $_POST = ['csrf_token' => $this->csrf->token()];
        $_FILES = ['logo' => ['error' => UPLOAD_ERR_OK, 'tmp_name' => $this->temporaryUpload]];
        $this->controller->uploadLogo();

        $newLogo = $this->settings->get('event_logo_path');
        self::assertMatchesRegularExpression('/\A[a-f0-9]{32}\.png\z/', $newLogo);
        self::assertFileExists($this->uploadDirectory . DIRECTORY_SEPARATOR . $newLogo);
        self::assertFileDoesNotExist($this->uploadDirectory . DIRECTORY_SEPARATOR . $oldLogo);
        self::assertSame('image/png', (new \finfo(FILEINFO_MIME_TYPE))->file(
            $this->uploadDirectory . DIRECTORY_SEPARATOR . $newLogo
        ));
        self::assertSame(303, http_response_code());
    }

    public function testInvalidLogoTypesAndOversizedFilesAreRejected(): void
    {
        $this->sessions->authenticateAdmin();
        $this->temporaryUpload = tempnam(sys_get_temp_dir(), 'streambase-upload-');
        file_put_contents($this->temporaryUpload, '<svg onload="alert(1)"></svg>');
        $_POST = ['csrf_token' => $this->csrf->token()];
        $_FILES = ['logo' => ['error' => UPLOAD_ERR_OK, 'tmp_name' => $this->temporaryUpload]];
        $this->controller->uploadLogo();
        self::assertSame(422, http_response_code());
        self::assertSame('', $this->settings->get('event_logo_path'));

        file_put_contents($this->temporaryUpload, str_repeat('x', 2097153));
        $this->controller->uploadLogo();
        self::assertSame(422, http_response_code());
        self::assertSame('', $this->settings->get('event_logo_path'));
    }

    public function testMalformedImageDataIsRejected(): void
    {
        $this->sessions->authenticateAdmin();
        $this->makePngUpload();
        $contents = file_get_contents($this->temporaryUpload);
        self::assertIsString($contents);
        file_put_contents($this->temporaryUpload, substr($contents, 0, 33));

        $_POST = ['csrf_token' => $this->csrf->token()];
        $_FILES = ['logo' => ['error' => UPLOAD_ERR_OK, 'tmp_name' => $this->temporaryUpload]];
        $this->controller->uploadLogo();

        self::assertSame(422, http_response_code());
        self::assertSame('', $this->settings->get('event_logo_path'));
    }

    public function testRemovingLogoRequiresCsrfAndClearsConfiguration(): void
    {
        $this->sessions->authenticateAdmin();
        $this->makePngUpload();
        $_POST = ['csrf_token' => $this->csrf->token()];
        $_FILES = ['logo' => ['error' => UPLOAD_ERR_OK, 'tmp_name' => $this->temporaryUpload]];
        $this->controller->uploadLogo();
        $file = $this->settings->get('event_logo_path');

        $_POST = ['csrf_token' => 'invalid'];
        $this->controller->removeLogo();
        self::assertSame(403, http_response_code());
        self::assertSame($file, $this->settings->get('event_logo_path'));

        $_POST = ['csrf_token' => $this->csrf->token()];
        $this->controller->removeLogo();
        self::assertSame('', $this->settings->get('event_logo_path'));
        self::assertFileDoesNotExist($this->uploadDirectory . DIRECTORY_SEPARATOR . $file);
    }

    /** @return array<string, string> */
    private function settingsPost(string $title, string $description, string $mode, string $password): array
    {
        return [
            'csrf_token' => $this->csrf->token(),
            'event_title' => $title,
            'event_description' => $description,
            'viewer_access_mode' => $mode,
            'viewer_password' => $password,
        ];
    }

    private function makePngUpload(): void
    {
        $image = imagecreatetruecolor(2, 2);
        $this->temporaryUpload = tempnam(sys_get_temp_dir(), 'streambase-upload-');
        imagepng($image, $this->temporaryUpload);
    }
}
