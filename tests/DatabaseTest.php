<?php

declare(strict_types=1);

namespace Streambase\Tests;

use PHPUnit\Framework\TestCase;
use Streambase\Database\Database;
use Streambase\Database\Migrator;

final class DatabaseTest extends TestCase
{
    public function testDatabaseMigrationsAreRepeatable(): void
    {
        $path = sys_get_temp_dir() . '/streambase-' . bin2hex(random_bytes(6)) . '.sqlite';
        $pdo = Database::connect($path);
        $migrator = new Migrator($pdo);

        $migrator->migrate(dirname(__DIR__) . '/database/migrations');
        $migrator->migrate(dirname(__DIR__) . '/database/migrations');

        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name")->fetchAll();
        $names = array_column($tables, 'name');
        self::assertContains('settings', $names);
        self::assertContains('schema_migrations', $names);

        $pdo = null;
        @unlink($path);
    }
}
