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

    public function streamStatus(): ?bool
    {
        if ($this->requester !== null) {
            $body = ($this->requester)($this->apiUrl . '/v3/paths/list');
            return $this->parseStreamStatus($body);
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
            return null;
        }

        $statusLine = $http_response_header[0] ?? '';
        if (!preg_match('/\AHTTP\/\S+\s+200(?:\s|\z)/', $statusLine)) {
            return null;
        }

        return $this->parseStreamStatus($body);
    }

    public function isStreamActive(): bool
    {
        return $this->streamStatus() === true;
    }

    private function parseStreamStatus(string|false $body): ?bool
    {
        if ($body === false) {
            return null;
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded) || !isset($decoded['items']) || !is_array($decoded['items'])) {
            return null;
        }

        foreach ($decoded['items'] as $item) {
            if (!is_array($item) || !is_string($item['name'] ?? null)) {
                return null;
            }
            if ($item['name'] !== 'live/stream') {
                continue;
            }

            if (($item['ready'] ?? null) === true || ($item['ready'] ?? null) === 1) {
                return true;
            }
            if (($item['ready'] ?? null) === false || ($item['ready'] ?? null) === 0) {
                return false;
            }
            return null;
        }

        return false;
    }
}
