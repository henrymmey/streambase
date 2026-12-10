<?php

declare(strict_types=1);

namespace Streambase\Database;

use PDO;
use RuntimeException;

final class Migrator
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function migrate(string $directory): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                migration TEXT PRIMARY KEY,
                applied_at TEXT NOT NULL
            )'
        );

        $files = glob(rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        sort($files);

        foreach ($files as $file) {
            $name = basename($file);
            $statement = $this->pdo->prepare('SELECT 1 FROM schema_migrations WHERE migration = :migration');
            $statement->execute(['migration' => $name]);
            if ($statement->fetchColumn() !== false) {
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException('Unable to read migration.');
            }

            $this->pdo->beginTransaction();
            try {
                $this->pdo->exec($sql);
                $insert = $this->pdo->prepare(
                    'INSERT INTO schema_migrations (migration, applied_at) VALUES (:migration, :applied_at)'
                );
                $insert->execute([
                    'migration' => $name,
                    'applied_at' => gmdate('c'),
                ]);
                $this->pdo->commit();
            } catch (\Throwable $error) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $error;
            }
        }
    }
}
