<?php

declare(strict_types=1);

namespace Streambase\Controllers;

use Streambase\Repositories\SettingsRepository;
use Streambase\Support\Csrf;
use Streambase\Support\SessionManager;

final class ViewerController
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly SessionManager $sessions,
        private readonly Csrf $csrf,
    )
    {
    }

    public function handle(): string
    {
        $configured = $this->settings->getEventSettings();
        $title = $configured['event_title'] !== ''
            ? $configured['event_title']
            : 'Live Stream';
        $mode = $this->settings->get('viewer_access_mode', 'public');
        $viewerHash = $this->settings->get('viewer_password_hash');
        $locked = $mode === 'password'
            && ($viewerHash === '' || !$this->sessions->isViewerAuthenticated($viewerHash));

        $view = [
            'title' => $title,
            'description' => $configured['event_description'],
            'logoUrl' => $this->safeLogoUrl($configured['event_logo_path']),
            'hlsUrl' => '/hls/stream/index.m3u8',
            'locked' => $locked,
            'unlockError' => '',
            'csrfToken' => $this->csrf->token(),
        ];

        ob_start();
        require dirname(__DIR__) . '/Views/viewer.php';
        return (string) ob_get_clean();
    }

    public function unlock(): string
    {
        if (!$this->csrf->validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            return $this->renderLocked('The form session expired. Please try again.');
        }

        $mode = $this->settings->get('viewer_access_mode', 'public');
        $viewerHash = $this->settings->get('viewer_password_hash');
        $password = $_POST['viewer_password'] ?? null;
        if ($mode !== 'password'
            || $viewerHash === ''
            || !is_string($password)
            || !password_verify($password, $viewerHash)) {
            http_response_code(401);
            return $this->renderLocked('The viewer password is incorrect.');
        }

        $this->sessions->unlockViewer($viewerHash);
        header('Location: /');
        http_response_code(303);
        return '';
    }

    private function renderLocked(string $error): string
    {
        $configured = $this->settings->getEventSettings();
        $title = $configured['event_title'] !== ''
            ? $configured['event_title']
            : 'Live Stream';

        $view = [
            'title' => $title,
            'description' => $configured['event_description'],
            'logoUrl' => $this->safeLogoUrl($configured['event_logo_path']),
            'hlsUrl' => '/hls/stream/index.m3u8',
            'locked' => true,
            'unlockError' => $error,
            'csrfToken' => $this->csrf->token(),
        ];

        ob_start();
        require dirname(__DIR__) . '/Views/viewer.php';
        return (string) ob_get_clean();
    }

    private function safeLogoUrl(string $path): ?string
    {
        if (!preg_match('/\A[a-f0-9]{32}\.png\z/', $path)) {
            return null;
        }

        return '/uploads/' . $path;
    }
}
