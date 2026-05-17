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

    public function test_resolves_relative_storage_paths_against_app_root(): void
    {
        $config = new Config([
            'STORAGE_IMAGES_ORIGINALS' => 'storage/images/originals',
            'STORAGE_IMAGES_GENERATED' => 'storage/images/generated',
            'LOG_PATH' => 'var/log/app.log',
            'TWIG_CACHE' => 'var/cache/twig',
        ], '/srv/app');

        self::assertSame('/srv/app/storage/images/originals', $config->originalsPath());
        self::assertSame('/srv/app/storage/images/generated', $config->generatedPath());
        self::assertSame('/srv/app/var/log/app.log', $config->logPath());
        self::assertSame('/srv/app/var/cache/twig', $config->twigCache());
    }

    public function test_leaves_absolute_storage_paths_unchanged(): void
    {
        $config = new Config([
            'STORAGE_IMAGES_ORIGINALS' => '/abs/originals',
            'STORAGE_IMAGES_GENERATED' => '/abs/generated',
            'LOG_PATH' => '/abs/log/app.log',
            'TWIG_CACHE' => '/abs/cache',
        ], '/srv/app');

        self::assertSame('/abs/originals', $config->originalsPath());
        self::assertSame('/abs/generated', $config->generatedPath());
        self::assertSame('/abs/log/app.log', $config->logPath());
        self::assertSame('/abs/cache', $config->twigCache());
    }

    public function test_returns_raw_storage_paths_when_no_app_root_provided(): void
    {
        $config = new Config([
            'STORAGE_IMAGES_ORIGINALS' => 'relative/originals',
            'STORAGE_IMAGES_GENERATED' => 'relative/generated',
            'LOG_PATH' => 'relative/log',
            'TWIG_CACHE' => 'relative/cache',
        ]);

        self::assertSame('relative/originals', $config->originalsPath());
        self::assertSame('relative/generated', $config->generatedPath());
        self::assertSame('relative/log', $config->logPath());
        self::assertSame('relative/cache', $config->twigCache());
    }
}
