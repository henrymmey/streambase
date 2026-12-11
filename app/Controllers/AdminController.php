<?php

declare(strict_types=1);

namespace Streambase\Controllers;

use InvalidArgumentException;
use PDOException;
use RuntimeException;
use Streambase\Repositories\SettingsRepository;
use Streambase\Services\LogoStorage;
use Streambase\Services\MediaMTXStatusService;
use Streambase\Support\Csrf;
use Streambase\Support\SessionManager;

final class AdminController
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly SessionManager $sessions,
        private readonly Csrf $csrf,
        private readonly LogoStorage $logos,
        private readonly MediaMTXStatusService $streamStatus,
        private readonly string $appUrl,
    ) {
    }

    public function dashboard(string $error = ''): string
    {
        if (!$this->requireAdmin()) {
            return '';
        }

        $notice = '';
        if ($error === '' && isset($_SESSION['admin_notice']) && is_string($_SESSION['admin_notice'])) {
            $notice = $_SESSION['admin_notice'];
            unset($_SESSION['admin_notice']);
        }

        $view = [
            'csrfToken' => $this->csrf->token(),
            'settings' => $this->settings->getEventSettings(),
            'accessMode' => $this->settings->get('viewer_access_mode', 'public') === 'password'
                ? 'password'
                : 'public',
            'hasViewerPassword' => $this->settings->get('viewer_password_hash') !== '',
            'streamStatus' => $this->streamStatus->streamStatus(),
            'logoConfigured' => preg_match(
                '/\A[a-f0-9]{32}\.png\z/',
                $this->settings->get('event_logo_path')
            ) === 1,
            'obsServer' => $this->obsServerUrl(),
            'notice' => $notice,
            'error' => $error,
        ];

        ob_start();
        require dirname(__DIR__) . '/Views/admin.php';
        return (string) ob_get_clean();
    }

    public function updateSettings(): string
    {
        if (!$this->requireAdmin()) {
            return '';
        }
        if (!$this->validCsrf()) {
            http_response_code(403);
            return $this->dashboard('The form session expired. Please try again.');
        }

        $title = $_POST['event_title'] ?? null;
        $description = $_POST['event_description'] ?? null;
        $mode = $_POST['viewer_access_mode'] ?? null;
        $password = $_POST['viewer_password'] ?? null;
        if (!is_string($title)
            || !is_string($description)
            || !is_string($mode)
            || !is_string($password)
            || preg_match('//u', $title) !== 1
            || preg_match('//u', $description) !== 1
            || strlen($title) > 480
            || strlen($description) > 12000
            || !in_array($mode, ['public', 'password'], true)
            || strlen($password) > 72) {
            http_response_code(422);
            return $this->dashboard('Enter valid event details and access settings.');
        }

        $viewerHash = $this->settings->get('viewer_password_hash');
        if ($password !== '') {
            if (strlen($password) < 12) {
                http_response_code(422);
                return $this->dashboard('The viewer password must be at least 12 characters.');
            }
            $viewerHash = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($mode === 'password' && $viewerHash === '') {
            http_response_code(422);
            return $this->dashboard('Set a viewer password before enabling protected access.');
        }

        $this->settings->setMany([
            'event_title' => trim($title),
            'event_description' => trim($description),
            'viewer_access_mode' => $mode,
            'viewer_password_hash' => $viewerHash,
        ]);
        return $this->redirectWithNotice('Event settings saved.');
    }

    public function uploadLogo(): string
    {
        if (!$this->requireAdmin()) {
            return '';
        }
        if (!$this->validCsrf()) {
            http_response_code(403);
            return $this->dashboard('The form session expired. Please try again.');
        }

        try {
            $newLogo = $this->logos->store($_FILES['logo'] ?? []);
        } catch (InvalidArgumentException $error) {
            http_response_code(422);
            return $this->dashboard($error->getMessage());
        } catch (RuntimeException) {
            http_response_code(500);
            return $this->dashboard('The logo could not be saved. Check private storage permissions and available space.');
        }

        $oldLogo = $this->settings->get('event_logo_path');
        try {
            $this->settings->set('event_logo_path', $newLogo);
        } catch (PDOException $error) {
            $this->logos->delete($newLogo);
            throw $error;
        }

        try {
            $this->logos->delete($oldLogo);
        } catch (RuntimeException) {
            return $this->redirectWithNotice(
                'The new logo is active, but the previous file could not be removed.'
            );
        }

        return $this->redirectWithNotice('Event logo uploaded.');
    }

    public function removeLogo(): string
    {
        if (!$this->requireAdmin()) {
            return '';
        }
        if (!$this->validCsrf()) {
            http_response_code(403);
            return $this->dashboard('The form session expired. Please try again.');
        }

        $oldLogo = $this->settings->get('event_logo_path');
        $this->settings->set('event_logo_path', '');
        try {
            $this->logos->delete($oldLogo);
        } catch (RuntimeException) {
            return $this->redirectWithNotice(
                'The logo was removed from the event, but its old file could not be deleted.'
            );
        }

        return $this->redirectWithNotice('Event logo removed.');
    }

    private function requireAdmin(): bool
    {
        if ($this->sessions->isAdminAuthenticated()) {
            return true;
        }

        header('Location: /admin/login');
        http_response_code(303);
        return false;
    }

    private function validCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        return is_string($token) && $this->csrf->validate($token);
    }

    private function redirectWithNotice(string $notice): string
    {
        $_SESSION['admin_notice'] = $notice;
        header('Location: /admin');
        http_response_code(303);
        return '';
    }

    private function obsServerUrl(): string
    {
        $host = parse_url($this->appUrl, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return 'rtmp://<host>:1935/live';
        }

        if (str_contains($host, ':')) {
            $host = '[' . $host . ']';
        }

        return 'rtmp://' . $host . ':1935/live';
    }
}
