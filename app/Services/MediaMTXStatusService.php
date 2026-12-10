<?php

declare(strict_types=1);

namespace Streambase\Services;

final class MediaMTXStatusService
{
    public function __construct(
        private readonly string $apiUrl,
        private readonly ?\Closure $requester = null
    )
    {
    }

    public function isStreamActive(): bool
    {
        if ($this->requester !== null) {
            $body = ($this->requester)($this->apiUrl . '/v3/paths/list');
            return $this->parseActiveStream($body);
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 2,
                'ignore_errors' => true,
            ],
        ]);

        $body = @file_get_contents($this->apiUrl . '/v3/paths/list', false, $context);
        if ($body === false) {
            return false;
        }

        return $this->parseActiveStream($body);
    }

    private function parseActiveStream(string|false $body): bool
    {
        if ($body === false) {
            return false;
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return false;
        }

        foreach ($decoded['items'] ?? [] as $item) {
            if (($item['name'] ?? null) === 'live/stream'
                && (($item['ready'] ?? false) === true || ($item['ready'] ?? null) === 1)) {
                return true;
            }
        }

        return false;
    }
}
