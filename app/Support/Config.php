<?php

declare(strict_types=1);

namespace Streambase\Support;

use InvalidArgumentException;

final class Config
{
    private function __construct(
        public readonly string $environment,
        public readonly bool $debug,
        public readonly string $appUrl,
        public readonly string $appKey,
        public readonly string $databasePath,
        public readonly string $logPath,
    ) {
    }

    public static function fromEnvironment(): self
    {
        $environment = strtolower(Env::get('APP_ENV', 'local') ?? 'local');
        if (!in_array($environment, ['local', 'testing', 'production'], true)) {
            throw new InvalidArgumentException('Invalid application environment.');
        }

        $debugValue = strtolower(Env::get('APP_DEBUG', $environment === 'production' ? 'false' : 'true') ?? 'false');
        $debug = in_array($debugValue, ['1', 'true', 'yes', 'on'], true);

        $appUrl = rtrim(Env::get('APP_URL', 'http://localhost:8080') ?? 'http://localhost:8080', '/');
        if (!filter_var($appUrl, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('Invalid application URL.');
        }

        $appKey = Env::get('APP_KEY');
        if ($appKey === null || strlen($appKey) < 32 || str_contains($appKey, 'replace-with')) {
            throw new InvalidArgumentException('Application key must contain at least 32 characters.');
        }

        $databasePath = Env::get('DATABASE_PATH', dirname(__DIR__, 2) . '/storage/database/streambase.sqlite')
            ?? dirname(__DIR__, 2) . '/storage/database/streambase.sqlite';
        $logPath = Env::get('LOG_PATH', dirname(__DIR__, 2) . '/storage/logs/app.log')
            ?? dirname(__DIR__, 2) . '/storage/logs/app.log';

        self::validatePrivatePath($databasePath, 'Database');
        self::validatePrivatePath($logPath, 'Log');

        return new self(
            $environment,
            $debug,
            $appUrl,
            $appKey,
            $databasePath,
            $logPath,
        );
    }

    private static function validatePrivatePath(string $path, string $label): void
    {
        $publicDirectory = realpath(dirname(__DIR__, 2) . '/public');
        $candidateDirectory = realpath(dirname($path));
        if ($publicDirectory !== false && $candidateDirectory !== false && str_starts_with($candidateDirectory, $publicDirectory)) {
            throw new InvalidArgumentException($label . ' path must be outside the public directory.');
        }

        if ($path === '' || str_contains($path, "\0")) {
            throw new InvalidArgumentException($label . ' path is invalid.');
        }
    }
}
