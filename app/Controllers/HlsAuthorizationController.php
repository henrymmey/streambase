<?php

declare(strict_types=1);

namespace Streambase\Controllers;

use Streambase\Repositories\SettingsRepository;
use Streambase\Support\SessionManager;

final class HlsAuthorizationController
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly SessionManager $sessions,
    ) {
    }

    public function handle(): array
    {
        $mode = $this->settings->get('viewer_access_mode', 'public');
        if ($mode !== 'password') {
            http_response_code(204);
            return [];
        }

        $viewerHash = $this->settings->get('viewer_password_hash');
        if ($viewerHash === '' || !$this->sessions->isViewerAuthenticated($viewerHash)) {
            http_response_code(403);
            return [];
        }

        http_response_code(204);
        return [];
    }
}
