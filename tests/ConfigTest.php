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
        putenv('UPLOADS_PATH');
        putenv('MEDIAMTX_API_URL');
        putenv('MTX_PUBLISH_USERNAME');
        putenv('MTX_PUBLISH_PASSWORD');
        unset(
            $_ENV['APP_ENV'], $_ENV['APP_DEBUG'], $_ENV['APP_URL'], $_ENV['APP_KEY'],
            $_ENV['DATABASE_PATH'], $_ENV['LOG_PATH'], $_ENV['MEDIAMTX_API_URL'],
            $_ENV['UPLOADS_PATH'],
            $_ENV['MTX_PUBLISH_USERNAME'], $_ENV['MTX_PUBLISH_PASSWORD']
        );
        putenv('MTX_PUBLISH_USERNAME=streambase');
        putenv('MTX_PUBLISH_PASSWORD=' . str_repeat('p', 32));
        $_ENV['MTX_PUBLISH_USERNAME'] = 'streambase';
        $_ENV['MTX_PUBLISH_PASSWORD'] = str_repeat('p', 32);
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

    public function testUploadsPathCannotBeThePublicDocumentRoot(): void
    {
        putenv('APP_KEY=' . str_repeat('a', 32));
        putenv('UPLOADS_PATH=' . dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public');

        $this->expectException(\InvalidArgumentException::class);
        Config::fromEnvironment();
    }

    public function testUploadsPathCannotBeCreatedInsideThePublicDocumentRoot(): void
    {
        putenv('APP_KEY=' . str_repeat('a', 32));
        putenv('UPLOADS_PATH=' . dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'uploads-not-created');

        $this->expectException(\InvalidArgumentException::class);
        Config::fromEnvironment();
    }
}
