<?php

declare(strict_types=1);

namespace Streambase\Controllers;

use PDO;
use Streambase\Database\Database;

final class HealthController
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function handle(): array
    {
        if (!Database::isAvailable($this->pdo)) {
            http_response_code(503);
            return ['status' => 'unavailable'];
        }

        http_response_code(200);
        return ['status' => 'ok'];
    }
}
