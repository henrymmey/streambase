<?php

declare(strict_types=1);

use Streambase\Database\Database;
use Streambase\Database\Migrator;
use Streambase\Support\Config;
use Streambase\Support\Env;
use Streambase\Support\ErrorHandler;
use Streambase\Support\Logger;
use Streambase\Support\Router;

require_once dirname(__DIR__) . '/vendor/autoload.php';

Env::load(dirname(__DIR__) . '/.env');
$config = Config::fromEnvironment();
$logger = new Logger($config->logPath);
ErrorHandler::register($config, $logger);

$pdo = Database::connect($config->databasePath);
(new Migrator($pdo))->migrate(dirname(__DIR__) . '/database/migrations');

$sessions = new Streambase\Support\SessionManager(str_starts_with(strtolower($config->appUrl), 'https://'));
$sessions->start();
$csrf = new Streambase\Support\Csrf($sessions);
$settings = new Streambase\Repositories\SettingsRepository($pdo);

$adminPassword = Env::get('ADMIN_PASSWORD', '') ?? '';
$adminPasswordHash = Env::get('ADMIN_PASSWORD_HASH', '') ?? '';
$adminAuth = new Streambase\Controllers\AdminAuthController(
    $settings,
    new Streambase\Repositories\LoginAttemptRepository($pdo),
    $sessions,
    $csrf,
);
$adminAuth->ensureAdminCredential($adminPassword, $adminPasswordHash);

$router = new Router();
$router->get('/', static function () use ($settings, $sessions, $csrf): string {
    return (new Streambase\Controllers\ViewerController(
        $settings,
        $sessions,
        $csrf,
    ))->handle();
});
$router->post('/viewer/unlock', static function () use ($settings, $sessions, $csrf): string {
    return (new Streambase\Controllers\ViewerController(
        $settings,
        $sessions,
        $csrf,
    ))->unlock();
});
$router->get('/admin/login', static fn(): string => $adminAuth->loginPage());
$router->post('/admin/login', static fn(): string => $adminAuth->login());
$router->post('/admin/logout', static fn(): string => $adminAuth->logout());
$admin = new Streambase\Controllers\AdminController(
    $settings,
    $sessions,
    $csrf,
    new Streambase\Services\LogoStorage($config->uploadsPath),
    new Streambase\Services\MediaMTXStatusService($config->mediamtxApiUrl),
    $config->appUrl,
);
$router->get('/admin', static fn(): string => $admin->dashboard());
$router->post('/admin/settings', static fn(): string => $admin->updateSettings());
$router->post('/admin/logo', static fn(): string => $admin->uploadLogo());
$router->post('/admin/logo/remove', static fn(): string => $admin->removeLogo());
$router->get('/hls/auth', static function () use ($settings, $sessions): array {
    return (new Streambase\Controllers\HlsAuthorizationController($settings, $sessions))->handle();
});
$router->get('/health', static function () use ($pdo): array {
    return (new Streambase\Controllers\HealthController($pdo))->handle();
});
$router->get('/health/stream', static function () use ($config): array {
    if (!in_array($config->environment, ['local', 'testing'], true)) {
        http_response_code(404);
        return ['status' => 'not_found'];
    }

    return (new Streambase\Controllers\StreamStatusController(
        new Streambase\Services\MediaMTXStatusService($config->mediamtxApiUrl)
    ))->handle();
});

return $router;
