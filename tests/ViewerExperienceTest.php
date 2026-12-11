<?php

declare(strict_types=1);

namespace Streambase\Tests;

use PHPUnit\Framework\TestCase;
use Streambase\Controllers\ViewerController;
use Streambase\Database\Database;
use Streambase\Database\Migrator;
use Streambase\Repositories\SettingsRepository;
use Streambase\Support\Csrf;
use Streambase\Support\Router;
use Streambase\Support\SessionManager;

final class ViewerExperienceTest extends TestCase
{
    private string $databasePath;

    protected function setUp(): void
    {
        $this->databasePath = sys_get_temp_dir() . '/streambase-viewer-' . bin2hex(random_bytes(6)) . '.sqlite';
        $pdo = Database::connect($this->databasePath);
        (new Migrator($pdo))->migrate(dirname(__DIR__) . '/database/migrations');
        $GLOBALS['viewer_test_pdo'] = $pdo;
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['viewer_test_pdo']);
        @unlink($this->databasePath);
    }

    public function testViewerRendersConfiguredSettingsAndEscapesHtml(): void
    {
        $pdo = $GLOBALS['viewer_test_pdo'];
        $insert = $pdo->prepare(
            'INSERT INTO settings (key, value, updated_at) VALUES (:key, :value, :updated_at)'
        );
        $insert->execute([
            'key' => 'event_title',
            'value' => '<strong>Spring Showcase</strong>',
            'updated_at' => gmdate('c'),
        ]);
        $insert->execute([
            'key' => 'event_description',
            'value' => 'Doors open & seating is limited',
            'updated_at' => gmdate('c'),
        ]);
        $insert->execute([
            'key' => 'event_logo_path',
            'value' => '0123456789abcdef0123456789abcdef.png',
            'updated_at' => gmdate('c'),
        ]);

        $html = $this->viewerController($pdo)->handle();

        self::assertStringContainsString('&lt;strong&gt;Spring Showcase&lt;/strong&gt;', $html);
        self::assertStringContainsString('Doors open &amp; seating is limited', $html);
        self::assertStringContainsString('src="/uploads/0123456789abcdef0123456789abcdef.png"', $html);
        self::assertStringContainsString('/hls/stream/index.m3u8', $html);
    }

    public function testMissingOptionalBrandingUsesSafeGenericDefaults(): void
    {
        $pdo = $GLOBALS['viewer_test_pdo'];
        $html = $this->viewerController($pdo)->handle();

        self::assertStringContainsString('<h1>Live Stream</h1>', $html);
        self::assertStringNotContainsString('class="event-logo"', $html);
        self::assertStringNotContainsString('class="event-description"', $html);
    }

    public function testUntrustedLogoUrlsAreRejected(): void
    {
        $pdo = $GLOBALS['viewer_test_pdo'];
        $insert = $pdo->prepare(
            'INSERT INTO settings (key, value, updated_at) VALUES (:key, :value, :updated_at)'
        );
        $insert->execute([
            'key' => 'event_logo_path',
            'value' => 'https://example.com/tracker.svg',
            'updated_at' => gmdate('c'),
        ]);

        $html = $this->viewerController($pdo)->handle();

        self::assertStringNotContainsString('example.com', $html);
        self::assertStringNotContainsString('class="event-logo"', $html);
    }

    public function testRootRouteAndViewerAssetsExist(): void
    {
        $pdo = $GLOBALS['viewer_test_pdo'];
        $router = new Router();
        $router->get('/', fn(): string => $this->viewerController($pdo)->handle());

        ob_start();
        $html = $router->dispatch('GET', '/');
        ob_end_clean();

        self::assertIsString($html);
        self::assertStringContainsString('<video id="stream-player"', $html);
        self::assertFileExists(dirname(__DIR__) . '/public/assets/hls.min.js');
        self::assertFileExists(dirname(__DIR__) . '/public/assets/viewer.css');
        self::assertFileExists(dirname(__DIR__) . '/public/assets/viewer.js');
    }

    public function testViewerAssetsAndTemplateDoNotExposePublishingSecret(): void
    {
        $publicFiles = [
            dirname(__DIR__) . '/public/index.php',
            dirname(__DIR__) . '/public/assets/viewer.js',
            dirname(__DIR__) . '/public/assets/viewer.css',
            dirname(__DIR__) . '/app/Views/viewer.php',
        ];

        foreach ($publicFiles as $file) {
            $contents = file_get_contents($file);
            self::assertIsString($contents);
            self::assertStringNotContainsString('MTX_PUBLISH_PASSWORD', $contents);
            self::assertStringNotContainsString('replace-with-a-unique-publishing-secret', $contents);
        }
    }

    public function testPlayerIncludesNativeDetectionFallbackAndBoundedRetries(): void
    {
        $javascript = file_get_contents(dirname(__DIR__) . '/public/assets/viewer.js');

        self::assertIsString($javascript);
        self::assertStringContainsString('application/vnd.apple.mpegurl', $javascript);
        self::assertStringContainsString('Hls.isSupported()', $javascript);
        self::assertStringContainsString('networkRetryCount > 3', $javascript);
        self::assertStringContainsString('hls.destroy()', $javascript);
        self::assertStringContainsString('pagehide', $javascript);
        self::assertStringNotContainsString('autoplay', $javascript);
    }

    private function viewerController(\PDO $pdo): ViewerController
    {
        $sessions = new SessionManager(false);
        return new ViewerController(
            new SettingsRepository($pdo),
            $sessions,
            new Csrf($sessions),
        );
    }
}
