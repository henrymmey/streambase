<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $documentRoot = realpath(__DIR__);
    $decodedPath = rawurldecode($requestPath);
    if ($documentRoot !== false && !str_contains($decodedPath, "\0")) {
        $relativePath = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $decodedPath), DIRECTORY_SEPARATOR);
        $staticFile = realpath($documentRoot . DIRECTORY_SEPARATOR . $relativePath);
        if ($staticFile !== false
            && is_file($staticFile)
            && !preg_match('/\.php\z/i', $staticFile)
            && str_starts_with(
                $staticFile,
                rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            )) {
            return false;
        }
    }
}

try {
    $router = require dirname(__DIR__) . '/bootstrap/app.php';

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (PHP_SAPI === 'cli-server'
        && $method === 'GET'
        && preg_match('/\A\/uploads\/([a-f0-9]{32}\.png)\z/', $path, $matches) === 1) {
        $uploadsPath = \Streambase\Support\Env::get('UPLOADS_PATH', dirname(__DIR__) . '/storage/uploads')
            ?? dirname(__DIR__) . '/storage/uploads';
        $uploadsDirectory = realpath($uploadsPath);
        $logoPath = $uploadsDirectory === false
            ? false
            : realpath($uploadsDirectory . DIRECTORY_SEPARATOR . $matches[1]);
        $directoryPrefix = $uploadsDirectory === false
            ? ''
            : rtrim($uploadsDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($logoPath === false
            || !is_file($logoPath)
            || !str_starts_with($logoPath, $directoryPrefix)) {
            http_response_code(404);
            exit;
        }

        $logo = @fopen($logoPath, 'rb');
        if ($logo === false) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: image/png');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        fpassthru($logo);
        fclose($logo);
        exit;
    }

    $result = $router->dispatch($method, $path);

    if (is_string($result)) {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo $result;
    } else {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($result, JSON_UNESCAPED_SLASHES);
    }
} catch (Throwable $error) {
    $logDirectory = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($logDirectory)) {
        @mkdir($logDirectory, 0750, true);
    }
    @file_put_contents(
        $logDirectory . '/app.log',
        json_encode([
            'timestamp' => gmdate('c'),
            'level' => 'error',
            'message' => 'Application startup or request failed',
            'context' => [
                'exception' => get_class($error),
                'detail' => $error->getMessage(),
            ],
        ], JSON_UNESCAPED_SLASHES) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['status' => 'error'], JSON_UNESCAPED_SLASHES);
}
