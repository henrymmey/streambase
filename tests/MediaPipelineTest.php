<?php

declare(strict_types=1);

namespace Streambase\Tests;

use PHPUnit\Framework\TestCase;
use Streambase\Controllers\StreamStatusController;
use Streambase\Services\MediaMTXStatusService;

final class MediaPipelineTest extends TestCase
{
    public function testMediaMTXConfigurationUsesOneFixedPath(): void
    {
        $compose = file_get_contents(dirname(__DIR__) . '/docker-compose.yml');
        $mediamtx = file_get_contents(dirname(__DIR__) . '/deploy/mediamtx/mediamtx.yml');
        $nginx = file_get_contents(dirname(__DIR__) . '/deploy/nginx/default.conf');

        self::assertIsString($compose);
        self::assertIsString($mediamtx);
        self::assertIsString($nginx);
        self::assertStringContainsString('1935:1935', $compose);
        self::assertStringContainsString('rtmpAddress: :1935', $mediamtx);
        self::assertStringContainsString('hlsAddress: :8888', $mediamtx);
        self::assertStringContainsString('path: live/stream', $mediamtx);
        self::assertStringContainsString('location ^~ /hls/stream/', $nginx);
        self::assertStringContainsString('http://mediamtx:8888', $nginx);
        self::assertStringContainsString('auth_request /internal/hls-auth;', $nginx);
        self::assertStringContainsString('location = /internal/hls-auth', $nginx);
        self::assertStringContainsString('fastcgi_pass php:9000;', $nginx);
    }

    public function testPublishingSecretIsNotPresentInPublicOrNginxFiles(): void
    {
        $files = [
            dirname(__DIR__) . '/README.md',
            dirname(__DIR__) . '/public/index.php',
            dirname(__DIR__) . '/deploy/nginx/default.conf',
        ];

        foreach ($files as $file) {
            $contents = file_get_contents($file);
            self::assertIsString($contents);
            self::assertStringNotContainsString('replace-with-a-unique-publishing-secret', $contents);
        }
    }

    public function testLogoStorageIsServedReadOnlyOutsideTheWebRoot(): void
    {
        $compose = file_get_contents(dirname(__DIR__) . '/docker-compose.yml');
        $nginx = file_get_contents(dirname(__DIR__) . '/deploy/nginx/default.conf');

        self::assertIsString($compose);
        self::assertIsString($nginx);
        self::assertStringContainsString('streambase_uploads:/var/www/html/storage/uploads:ro', $compose);
        self::assertStringContainsString('location ^~ /uploads/', $nginx);
        self::assertStringContainsString('alias /var/www/html/storage/uploads/', $nginx);
        self::assertStringContainsString('client_max_body_size 3m;', $nginx);
    }

    public function testStatusControllerReportsOfflineAndActiveStates(): void
    {
        $offline = new MediaMTXStatusService(
            'http://mediamtx:9997',
            static fn(string $url): string => '{"items":[]}'
        );
        $active = new MediaMTXStatusService(
            'http://mediamtx:9997',
            static fn(string $url): string => '{"items":[{"name":"live/stream","ready":true}]}'
        );

        http_response_code(200);
        self::assertSame(['status' => 'offline'], (new StreamStatusController($offline))->handle());
        self::assertSame(503, http_response_code());

        http_response_code(200);
        self::assertSame(['status' => 'active'], (new StreamStatusController($active))->handle());
        self::assertSame(200, http_response_code());
    }

    public function testStatusControllerReportsUnknownWhenMediaMtxCannotBeQueried(): void
    {
        $unknown = new MediaMTXStatusService(
            'http://mediamtx:9997',
            static fn(string $url): string => 'not-json'
        );

        http_response_code(200);
        self::assertSame(['status' => 'unknown'], (new StreamStatusController($unknown))->handle());
        self::assertSame(503, http_response_code());

        $unavailable = new MediaMTXStatusService(
            'http://mediamtx:9997',
            static fn(string $url): false => false
        );
        self::assertNull($unavailable->streamStatus());

        $invalidItems = new MediaMTXStatusService(
            'http://mediamtx:9997',
            static fn(string $url): string => '{"items":[{"ready":true}]}'
        );
        self::assertNull($invalidItems->streamStatus());
    }
}
