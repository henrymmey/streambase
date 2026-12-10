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
}
