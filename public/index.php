<?php

declare(strict_types=1);

try {
    $router = require dirname(__DIR__) . '/bootstrap/app.php';

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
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
            'context' => ['exception' => get_class($error)],
        ], JSON_UNESCAPED_SLASHES) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['status' => 'error'], JSON_UNESCAPED_SLASHES);
}
