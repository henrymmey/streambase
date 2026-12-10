<?php

declare(strict_types=1);

use Streambase\Database\Database;
use Streambase\Database\Migrator;
use Streambase\Support\Config;
use Streambase\Support\Env;

require dirname(__DIR__) . '/vendor/autoload.php';

try {
    Env::load(dirname(__DIR__) . '/.env');
    $config = Config::fromEnvironment();
    $pdo = Database::connect($config->databasePath);
    (new Migrator($pdo))->migrate(dirname(__DIR__) . '/database/migrations');
    fwrite(STDOUT, "Database is initialized.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Database initialization failed.\n");
    exit(1);
}
