<?php

declare(strict_types=1);

namespace Streambase\Tests;

use PHPUnit\Framework\TestCase;
use Streambase\Support\Config;
use Streambase\Support\Env;

final class ConfigTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('APP_ENV');
        putenv('APP_DEBUG');
        putenv('APP_URL');
        putenv('APP_KEY');
        putenv('DATABASE_PATH');
        putenv('LOG_PATH');
        unset($_ENV['APP_ENV'], $_ENV['APP_DEBUG'], $_ENV['APP_URL'], $_ENV['APP_KEY'], $_ENV['DATABASE_PATH'], $_ENV['LOG_PATH']);
    }

    public function testConfigurationUsesSafeDebugDefaultInProduction(): void
    {
        putenv('APP_ENV=production');
        putenv('APP_KEY=' . str_repeat('a', 32));

        $config = Config::fromEnvironment();

        self::assertFalse($config->debug);
    }

    public function testInvalidEnvironmentFailsSafely(): void
    {
        putenv('APP_ENV=unexpected');
        putenv('APP_KEY=' . str_repeat('a', 32));

        $this->expectException(\InvalidArgumentException::class);
        Config::fromEnvironment();
    }

    public function testPlaceholderAppKeyIsRejected(): void
    {
        putenv('APP_ENV=local');
        putenv('APP_KEY=replace-with-a-random-32-character-key');

        $this->expectException(\InvalidArgumentException::class);
        Config::fromEnvironment();
    }
}
