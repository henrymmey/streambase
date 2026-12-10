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

$router = new Router();
$router->get('/health', static function () use ($pdo): array {
    return (new Streambase\Controllers\HealthController($pdo))->handle();
});

return $router;
