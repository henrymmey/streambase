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
        public readonly string $uploadsPath,
        public readonly string $mediamtxApiUrl,
        public readonly string $publishUsername,
        public readonly string $publishPassword,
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
        $uploadsPath = Env::get('UPLOADS_PATH', dirname(__DIR__, 2) . '/storage/uploads')
            ?? dirname(__DIR__, 2) . '/storage/uploads';

        self::validatePrivatePath($databasePath, 'Database');
        self::validatePrivatePath($logPath, 'Log');
        self::validatePrivatePath($uploadsPath, 'Uploads');

        $mediamtxApiUrl = rtrim(Env::get('MEDIAMTX_API_URL', 'http://mediamtx:9997') ?? 'http://mediamtx:9997', '/');
        if (!filter_var($mediamtxApiUrl, FILTER_VALIDATE_URL) || parse_url($mediamtxApiUrl, PHP_URL_HOST) === null) {
            throw new InvalidArgumentException('Invalid MediaMTX API URL.');
        }

        $publishUsername = Env::get('MTX_PUBLISH_USERNAME', 'streambase') ?? 'streambase';
        if (!preg_match('/\A[A-Za-z0-9._-]{1,64}\z/', $publishUsername)) {
            throw new InvalidArgumentException('Publishing username is invalid.');
        }

        $publishPassword = Env::get('MTX_PUBLISH_PASSWORD');
        if ($publishPassword === null
            || strlen($publishPassword) < 32
            || str_contains($publishPassword, 'replace-with')) {
            throw new InvalidArgumentException('Publishing password must contain at least 32 characters.');
        }

        return new self(
            $environment,
            $debug,
            $appUrl,
            $appKey,
            $databasePath,
            $logPath,
            $uploadsPath,
            $mediamtxApiUrl,
            $publishUsername,
            $publishPassword,
        );
    }

    private static function validatePrivatePath(string $path, string $label): void
    {
        if ($path === '' || str_contains($path, "\0")) {
            throw new InvalidArgumentException($label . ' path is invalid.');
        }

        $publicDirectory = realpath(dirname(__DIR__, 2) . '/public');
        if ($publicDirectory !== false) {
            $candidateDirectory = realpath(dirname($path));
            $candidatePath = realpath($path);
            if ($candidatePath === false) {
                $candidatePath = $candidateDirectory === false
                    ? $path
                    : $candidateDirectory . DIRECTORY_SEPARATOR . basename($path);
            }
            $publicPath = self::normalizePath($publicDirectory);
            $candidatePath = self::normalizePath($candidatePath);
            if ($candidatePath === $publicPath
                || str_starts_with($candidatePath, rtrim($publicPath, '/') . '/')) {
                throw new InvalidArgumentException($label . ' path must be outside the public directory.');
            }
        }
    }

    private static function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        if (!str_starts_with($path, '/') && !preg_match('/\A[A-Za-z]:\//', $path)) {
            $path = getcwd() . '/' . $path;
        }

        $prefix = '';
        if (preg_match('/\A[A-Za-z]:\//', $path)) {
            $prefix = substr($path, 0, 3);
            $path = substr($path, 3);
        } elseif (str_starts_with($path, '/')) {
            $prefix = '/';
            $path = substr($path, 1);
        }

        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }

        return rtrim($prefix . implode('/', $segments), '/');
    }
}
