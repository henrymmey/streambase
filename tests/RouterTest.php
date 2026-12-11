<?php

declare(strict_types=1);

namespace Streambase\Tests;

use PHPUnit\Framework\TestCase;
use Streambase\Support\Router;

final class RouterTest extends TestCase
{
    public function testHealthRouteDispatches(): void
    {
        $router = new Router();
        $router->get('/health', static fn(): array => ['status' => 'ok']);

        self::assertSame(['status' => 'ok'], $router->dispatch('GET', '/health'));
    }

    public function testUnknownRouteReturns404(): void
    {
        $router = new Router();

        ob_start();
        $result = $router->dispatch('GET', '/missing');
        ob_end_clean();

        self::assertSame(404, http_response_code());
        self::assertSame(['status' => 'not_found'], $result);
    }

    public function testPostRouteDispatches(): void
    {
        $router = new Router();
        $router->post('/submit', static fn(): array => ['status' => 'accepted']);

        self::assertSame(['status' => 'accepted'], $router->dispatch('POST', '/submit'));
    }
}
