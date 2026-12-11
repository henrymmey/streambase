<?php

declare(strict_types=1);

namespace Streambase\Controllers;

use Streambase\Repositories\LoginAttemptRepository;
use Streambase\Repositories\SettingsRepository;
use Streambase\Support\Csrf;
use Streambase\Support\SessionManager;

final class AdminAuthController
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly LoginAttemptRepository $attempts,
        private readonly SessionManager $sessions,
        private readonly Csrf $csrf,
    ) {
    }

    public function loginPage(): string
    {
        if ($this->sessions->isAdminAuthenticated()) {
            header('Location: /admin');
            http_response_code(303);
            return '';
        }

        $view = [
            'csrfToken' => $this->csrf->token(),
            'error' => '',
        ];
        ob_start();
        require dirname(__DIR__) . '/Views/admin-login.php';
        return (string) ob_get_clean();
    }

    public function login(): string
    {
        if (!$this->csrf->validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            return $this->loginError('The form session expired. Please try again.');
        }

        $ip = $this->attempts->clientIp();
        if ($this->attempts->failedCount($ip) >= 5) {
            http_response_code(429);
            header('Retry-After: 900');
            return $this->loginError('Too many login attempts. Please try again later.');
        }

        $password = $_POST['password'] ?? null;
        $hash = $this->settings->get('admin_password_hash');
        if (!is_string($password)
            || $hash === ''
            || !password_verify($password, $hash)) {
            $this->attempts->recordFailure($ip);
            http_response_code(401);
            return $this->loginError('The administrator credentials are invalid.');
        }

        $this->attempts->clear($ip);
        $this->sessions->authenticateAdmin();
        header('Location: /admin');
        http_response_code(303);
        return '';
    }

    public function logout(): string
    {
        if (!$this->sessions->isAdminAuthenticated()) {
            header('Location: /admin/login');
            http_response_code(303);
            return '';
        }

        if (!$this->csrf->validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            return 'Forbidden';
        }

        $this->sessions->invalidateAll();
        header('Location: /admin/login');
        http_response_code(303);
        return '';
    }

    private function loginError(string $error): string
    {
        $view = [
            'csrfToken' => $this->csrf->token(),
            'error' => $error,
        ];
        ob_start();
        require dirname(__DIR__) . '/Views/admin-login.php';
        return (string) ob_get_clean();
    }

    public function ensureAdminCredential(string $adminPassword, string $adminPasswordHash): void
    {
        if ($this->settings->get('admin_password_hash') !== '') {
            return;
        }

        if ($adminPasswordHash !== ''
            && password_get_info($adminPasswordHash)['algo'] !== null
            && password_get_info($adminPasswordHash)['algo'] !== 0) {
            $this->settings->set('admin_password_hash', $adminPasswordHash);
            return;
        }

        if (strlen($adminPassword) >= 12
            && !str_contains($adminPassword, 'replace-with')) {
            $this->settings->set('admin_password_hash', password_hash($adminPassword, PASSWORD_DEFAULT));
        }
    }
}
