<?php

declare(strict_types=1);

namespace Streambase\Tests;

use PHPUnit\Framework\TestCase;
use Streambase\Controllers\AdminController;
use Streambase\Controllers\AdminAuthController;
use Streambase\Controllers\HlsAuthorizationController;
use Streambase\Controllers\ViewerController;
use Streambase\Database\Database;
use Streambase\Database\Migrator;
use Streambase\Repositories\LoginAttemptRepository;
use Streambase\Repositories\SettingsRepository;
use Streambase\Services\LogoStorage;
use Streambase\Services\MediaMTXStatusService;
use Streambase\Support\Csrf;
use Streambase\Support\SessionManager;

final class AuthenticationTest extends TestCase
{
    private string $databasePath;
    private \PDO $pdo;
    private SettingsRepository $settings;
    private SessionManager $sessions;
    private Csrf $csrf;
    private LoginAttemptRepository $attempts;

    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $_SESSION = [];
        $this->databasePath = sys_get_temp_dir() . '/streambase-auth-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->pdo = Database::connect($this->databasePath);
        (new Migrator($this->pdo))->migrate(dirname(__DIR__) . '/database/migrations');
        $this->settings = new SettingsRepository($this->pdo);
        $this->sessions = new SessionManager(false);
        $this->sessions->start();
        $_SESSION = [];
        $this->csrf = new Csrf($this->sessions);
        $this->attempts = new LoginAttemptRepository($this->pdo);
        $_SERVER['REMOTE_ADDR'] = '192.0.2.10';
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $_SESSION = [];
        @unlink($this->databasePath);
    }

    public function testAdminCredentialBootstrapCreatesOnlyAHash(): void
    {
        $controller = $this->adminController();
        $controller->ensureAdminCredential('A-long-admin-password', '');

        $hash = $this->settings->get('admin_password_hash');
        self::assertNotSame('', $hash);
        self::assertStringStartsWith('$', $hash);
        self::assertStringNotContainsString('A-long-admin-password', $hash);
        self::assertTrue(password_verify('A-long-admin-password', $hash));
    }

    public function testAdminLoginAndLogoutRequireValidCsrfAndSession(): void
    {
        $controller = $this->adminController();
        $hash = password_hash('A-long-admin-password', PASSWORD_DEFAULT);
        $this->settings->set('admin_password_hash', $hash);

        $_POST = ['csrf_token' => 'invalid', 'password' => 'A-long-admin-password'];
        self::assertSame(403, $this->captureStatus(fn() => $controller->login()));
        self::assertFalse($this->sessions->isAdminAuthenticated());

        $_POST = ['csrf_token' => $this->csrf->token(), 'password' => 'A-long-admin-password'];
        $controller->login();
        self::assertTrue($this->sessions->isAdminAuthenticated());
        self::assertSame(303, http_response_code());

        $_POST = ['csrf_token' => 'invalid'];
        self::assertSame(403, $this->captureStatus(fn() => $controller->logout()));
        self::assertTrue($this->sessions->isAdminAuthenticated());

        $_POST = ['csrf_token' => $this->csrf->token()];
        $controller->logout();
        self::assertFalse($this->sessions->isAdminAuthenticated());
    }

    public function testLogoutRequiresAnAdminSession(): void
    {
        $controller = $this->adminController();
        $hash = password_hash('shared-viewer-password', PASSWORD_DEFAULT);
        $this->sessions->unlockViewer($hash);
        $_POST = ['csrf_token' => $this->csrf->token()];

        $controller->logout();

        self::assertSame(303, http_response_code());
        self::assertFalse($this->sessions->isAdminAuthenticated());
        self::assertTrue($this->sessions->isViewerAuthenticated($hash));
    }

    public function testAdminLoginRateLimitsRepeatedFailuresGenerically(): void
    {
        $this->settings->set('admin_password_hash', password_hash('A-long-admin-password', PASSWORD_DEFAULT));
        $controller = $this->adminController();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $_POST = ['csrf_token' => $this->csrf->token(), 'password' => 'wrong-password'];
            $html = $controller->login();
            self::assertStringContainsString('administrator credentials are invalid', $html);
            self::assertStringNotContainsString('wrong-password', $html);
        }

        $_POST = ['csrf_token' => $this->csrf->token(), 'password' => 'A-long-admin-password'];
        $html = $controller->login();
        self::assertStringContainsString('Too many login attempts', $html);
        self::assertSame(429, http_response_code());
    }

    public function testPublicAndProtectedViewerAndHlsAuthorization(): void
    {
        $viewer = new ViewerController($this->settings, $this->sessions, $this->csrf);
        $authorization = new HlsAuthorizationController($this->settings, $this->sessions);

        self::assertSame(204, $this->captureStatus(fn() => $authorization->handle()));
        self::assertStringContainsString('stream-player', $viewer->handle());

        $hash = password_hash('shared-viewer-password', PASSWORD_DEFAULT);
        $this->settings->set('viewer_access_mode', 'password');
        $this->settings->set('viewer_password_hash', $hash);

        $lockedHtml = $viewer->handle();
        self::assertStringContainsString('Viewer access required', $lockedHtml);
        self::assertStringNotContainsString('stream-player', $lockedHtml);
        self::assertSame(403, $this->captureStatus(fn() => $authorization->handle()));

        $_POST = ['csrf_token' => $this->csrf->token(), 'viewer_password' => 'shared-viewer-password'];
        self::assertSame(303, $this->captureStatus(fn() => $viewer->unlock()));
        self::assertTrue($this->sessions->isViewerAuthenticated($hash));
        self::assertSame(204, $this->captureStatus(fn() => $authorization->handle()));
    }

    public function testViewerPasswordChangeRevokesExistingViewerSessions(): void
    {
        $oldHash = password_hash('old-viewer-password', PASSWORD_DEFAULT);
        $this->settings->set('viewer_access_mode', 'password');
        $this->settings->set('viewer_password_hash', $oldHash);
        $this->sessions->unlockViewer($oldHash);
        self::assertTrue($this->sessions->isViewerAuthenticated($oldHash));

        $newHash = password_hash('new-viewer-password', PASSWORD_DEFAULT);
        $this->settings->set('viewer_password_hash', $newHash);

        self::assertFalse($this->sessions->isViewerAuthenticated($newHash));
        $authorization = new HlsAuthorizationController($this->settings, $this->sessions);
        self::assertSame(403, $this->captureStatus(fn() => $authorization->handle()));
    }

    public function testViewerAuthenticationDoesNotGrantAdminAccess(): void
    {
        $hash = password_hash('shared-viewer-password', PASSWORD_DEFAULT);
        $this->sessions->unlockViewer($hash);

        self::assertFalse($this->sessions->isAdminAuthenticated());
    }

    public function testAdminDashboardRequiresAnAdminSession(): void
    {
        $controller = new AdminController(
            $this->settings,
            $this->sessions,
            $this->csrf,
            new LogoStorage(sys_get_temp_dir() . '/unused-streambase-logos'),
            new MediaMTXStatusService(
                'http://mediamtx:9997',
                static fn(string $url): string => '{"items":[]}'
            ),
            'http://localhost:8080',
        );

        http_response_code(200);
        $controller->dashboard();
        self::assertSame(303, http_response_code());
        self::assertFalse($this->sessions->isAdminAuthenticated());

        $this->sessions->authenticateAdmin();
        $html = $controller->dashboard();
        self::assertStringContainsString('Administration', $html);
    }

    private function adminController(): AdminAuthController
    {
        return new AdminAuthController(
            $this->settings,
            $this->attempts,
            $this->sessions,
            $this->csrf,
        );
    }

    private function captureStatus(callable $callback): int
    {
        http_response_code(200);
        $callback();
        return http_response_code();
    }
}
