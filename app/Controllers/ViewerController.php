<?php

declare(strict_types=1);

namespace Streambase\Controllers;

use Streambase\Repositories\SettingsRepository;

final class ViewerController
{
    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function handle(): string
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
        ];

        ob_start();
        require dirname(__DIR__) . '/Views/viewer.php';
        return (string) ob_get_clean();
    }

    private function safeLogoUrl(string $path): ?string
    {
        if ($path === ''
            || (str_starts_with($path, '/') && !str_starts_with($path, '/uploads/'))
            || str_contains($path, '..')
            || str_contains($path, '\\')) {
            return null;
        }

        if (!str_starts_with($path, '/')) {
            $path = '/uploads/' . ltrim($path, '/');
        }

        if (!preg_match('/\A\/uploads\/[A-Za-z0-9][A-Za-z0-9._\/-]*\z/', $path)) {
            return null;
        }

        return $path;
    }
}
