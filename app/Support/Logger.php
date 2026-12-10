<?php

declare(strict_types=1);

namespace Streambase\Support;

use JsonException;

final class Logger
{
    public function __construct(private readonly string $path)
    {
    }

    public function error(string $message, array $context = []): void
    {
        $directory = dirname($this->path);
        if (!is_dir($directory)) {
            mkdir($directory, 0750, true);
        }

        $record = [
            'timestamp' => gmdate('c'),
            'level' => 'error',
            'message' => $message,
            'context' => $context,
        ];

        try {
            $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $line = json_encode([
                'timestamp' => gmdate('c'),
                'level' => 'error',
                'message' => 'Logging serialization failed',
            ], JSON_UNESCAPED_SLASHES);
        }

        file_put_contents($this->path, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
