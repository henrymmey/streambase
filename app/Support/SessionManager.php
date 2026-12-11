<?php

declare(strict_types=1);

namespace Streambase\Support;

final class SessionManager
{
    private const IDLE_SECONDS = 1800;
    private const ABSOLUTE_SECONDS = 28800;

    public function __construct(private readonly bool $secureCookies)
    {
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $this->secureCookies,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_secure', $this->secureCookies ? '1' : '0');
        session_start();
    }

    public function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public function validateCsrf(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    public function authenticateAdmin(): void
    {
        session_regenerate_id(true);
        $now = time();
        $_SESSION['auth'] = [
            'admin' => true,
            'admin_authenticated_at' => $now,
            'admin_last_activity' => $now,
        ];
    }

    public function isAdminAuthenticated(): bool
    {
        $auth = $_SESSION['auth'] ?? null;
        if (!is_array($auth) || ($auth['admin'] ?? false) !== true) {
            return false;
        }

        $now = time();
        $authenticatedAt = (int) ($auth['admin_authenticated_at'] ?? 0);
        $lastActivity = (int) ($auth['admin_last_activity'] ?? 0);
        if ($authenticatedAt === 0
            || $now - $authenticatedAt >= self::ABSOLUTE_SECONDS
            || $now - $lastActivity >= self::IDLE_SECONDS) {
            unset($_SESSION['auth']['admin'], $_SESSION['auth']['admin_authenticated_at'], $_SESSION['auth']['admin_last_activity']);
            return false;
        }

        $_SESSION['auth']['admin_last_activity'] = $now;
        return true;
    }

    public function unlockViewer(string $viewerPasswordHash): void
    {
        session_regenerate_id(true);
        $now = time();
        $_SESSION['viewer'] = [
            'unlocked' => true,
            'password_version' => hash('sha256', $viewerPasswordHash),
            'authenticated_at' => $now,
            'last_activity' => $now,
        ];
    }

    public function isViewerAuthenticated(string $viewerPasswordHash): bool
    {
        $viewer = $_SESSION['viewer'] ?? null;
        if (!is_array($viewer) || ($viewer['unlocked'] ?? false) !== true) {
            return false;
        }

        $now = time();
        $authenticatedAt = (int) ($viewer['authenticated_at'] ?? 0);
        $lastActivity = (int) ($viewer['last_activity'] ?? 0);
        if ($authenticatedAt === 0
            || $now - $authenticatedAt >= self::ABSOLUTE_SECONDS
            || $now - $lastActivity >= self::IDLE_SECONDS
            || !hash_equals((string) ($viewer['password_version'] ?? ''), hash('sha256', $viewerPasswordHash))) {
            unset($_SESSION['viewer']);
            return false;
        }

        $_SESSION['viewer']['last_activity'] = $now;
        return true;
    }

    public function invalidateViewer(): void
    {
        unset($_SESSION['viewer']);
    }

    public function invalidateAll(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
}
