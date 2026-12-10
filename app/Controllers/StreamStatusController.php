<?php

declare(strict_types=1);

namespace Streambase\Controllers;

use Streambase\Services\MediaMTXStatusService;

final class StreamStatusController
{
    public function __construct(private readonly MediaMTXStatusService $statusService)
    {
    }

    public function handle(): array
    {
        if (!$this->statusService->isStreamActive()) {
            http_response_code(503);
            return ['status' => 'offline'];
        }

        http_response_code(200);
        return ['status' => 'active'];
    }
}
