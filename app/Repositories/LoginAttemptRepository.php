<?php

declare(strict_types=1);

namespace Streambase\Repositories;

use PDO;

final class LoginAttemptRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function failedCount(string $ipAddress, int $windowSeconds = 900): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = :ip AND occurred_at >= :since'
        );
        $statement->execute([
            'ip' => $ipAddress,
            'since' => gmdate('c', time() - $windowSeconds),
        ]);

        return (int) $statement->fetchColumn();
    }

    public function recordFailure(string $ipAddress): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO login_attempts (ip_address, occurred_at) VALUES (:ip, :occurred_at)'
        );
        $statement->execute([
            'ip' => $ipAddress,
            'occurred_at' => gmdate('c'),
        ]);
    }

    public function clear(string $ipAddress): void
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip');
        $statement->execute(['ip' => $ipAddress]);
    }

    public function clientIp(): string
    {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if (is_string($forwarded) && $forwarded !== '') {
            $first = trim(explode(',', $forwarded)[0]);
            if (filter_var($first, FILTER_VALIDATE_IP) !== false) {
                return substr($first, 0, 45);
            }
        }

        $remote = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        return is_string($remote) ? substr($remote, 0, 45) : 'unknown';
    }
}
