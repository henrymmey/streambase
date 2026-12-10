<?php

declare(strict_types=1);

namespace Streambase\Support;

use Throwable;

final class ErrorHandler
{
    public static function register(Config $config, Logger $logger): void
    {
        set_exception_handler(static function (Throwable $error) use ($config, $logger): void {
            $logger->error('Unhandled exception', ['exception' => get_class($error)]);

            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');

            if ($config->debug) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'An unexpected error occurred.',
                ], JSON_UNESCAPED_SLASHES);
                return;
            }

            echo json_encode(['status' => 'error'], JSON_UNESCAPED_SLASHES);
        });
    }
}
