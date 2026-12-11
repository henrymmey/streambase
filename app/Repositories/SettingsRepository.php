<?php

declare(strict_types=1);

namespace Streambase\Repositories;

use PDO;

final class SettingsRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(string $key, string $default = ''): string
    {
        $statement = $this->pdo->prepare(
            'SELECT value FROM settings WHERE key = :key LIMIT 1'
        );
        $statement->execute(['key' => $key]);
        $value = $statement->fetchColumn();

        return $value === false ? $default : (string) $value;
    }

    public function getEventSettings(): array
    {
        return [
            'event_title' => trim($this->get('event_title', 'Live Stream')),
            'event_description' => trim($this->get('event_description')),
            'event_logo_path' => trim($this->get('event_logo_path')),
        ];
    }

    public function set(string $key, string $value): void
    {
        $this->setMany([$key => $value]);
    }

    /** @param array<string, string> $settings */
    public function setMany(array $settings): void
    {
        if ($settings === []) {
            return;
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO settings (key, value, updated_at) VALUES (:key, :value, :updated_at)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at'
        );
        $this->pdo->beginTransaction();
        try {
            foreach ($settings as $key => $value) {
                $statement->execute([
                    'key' => $key,
                    'value' => $value,
                    'updated_at' => gmdate('c'),
                ]);
            }
            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }
}
