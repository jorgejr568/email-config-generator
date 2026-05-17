<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Config;

use EmailConfig\Config\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function test_returns_typed_values_from_env_array(): void
    {
        $config = new Config([
            'APP_BASE_URL' => 'http://example.test/',
            'APP_DEBUG' => 'true',
            'DB_HOST' => 'db',
            'DB_PORT' => '3307',
            'DB_NAME' => 'foo',
            'DB_USER' => 'u',
            'DB_PASS' => 'p',
            'DB_TABLE_PREFIX' => 'X_',
            'STORAGE_IMAGES_ORIGINALS' => '/o',
            'STORAGE_IMAGES_GENERATED' => '/g',
            'LOG_PATH' => '/var/log/x.log',
            'TWIG_CACHE' => '/cache',
        ]);

        self::assertSame('http://example.test/', $config->baseUrl());
        self::assertTrue($config->debug());
        self::assertSame('db', $config->dbHost());
        self::assertSame(3307, $config->dbPort());
        self::assertSame('X_', $config->dbTablePrefix());
        self::assertSame('/o', $config->originalsPath());
        self::assertSame('/g', $config->generatedPath());
    }

    public function test_throws_for_missing_required_key(): void
    {
        $this->expectException(\RuntimeException::class);
        (new Config([]))->baseUrl();
    }
}
