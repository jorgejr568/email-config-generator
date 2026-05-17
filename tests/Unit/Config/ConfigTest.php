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

    public function test_db_table_prefix_accepts_valid_identifier(): void
    {
        $env = $this->validEnv();
        $env['DB_TABLE_PREFIX'] = 'app_42_';
        $config = new Config($env);
        self::assertSame('app_42_', $config->dbTablePrefix());
    }

    public function test_db_table_prefix_rejects_special_chars(): void
    {
        $env = $this->validEnv();
        $env['DB_TABLE_PREFIX'] = 'foo;DROP';
        $config = new Config($env);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/DB_TABLE_PREFIX/');
        $config->dbTablePrefix();
    }

    public function test_db_driver_defaults_to_mysql_when_unset(): void
    {
        $env = $this->validEnv();
        unset($env['DB_DRIVER']);
        $config = new Config($env);
        self::assertSame('mysql', $config->dbDriver());
    }

    public function test_db_driver_accepts_mysql(): void
    {
        $env = $this->validEnv();
        $env['DB_DRIVER'] = 'mysql';
        self::assertSame('mysql', (new Config($env))->dbDriver());
    }

    public function test_db_driver_accepts_sqlite(): void
    {
        $env = $this->validEnv();
        $env['DB_DRIVER'] = 'sqlite';
        self::assertSame('sqlite', (new Config($env))->dbDriver());
    }

    public function test_db_driver_rejects_unknown(): void
    {
        $env = $this->validEnv();
        $env['DB_DRIVER'] = 'pgsql';
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/DB_DRIVER/');
        (new Config($env))->dbDriver();
    }

    public function test_db_path_returns_resolved_path(): void
    {
        $env = $this->validEnv();
        $env['DB_PATH'] = 'var/db.sqlite';
        $config = new Config($env, '/app');
        self::assertSame('/app/var/db.sqlite', $config->dbPath());
    }

    public function test_db_path_throws_when_sqlite_driver_without_path(): void
    {
        $env = $this->validEnv();
        $env['DB_DRIVER'] = 'sqlite';
        unset($env['DB_PATH']);
        $config = new Config($env);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/DB_PATH/');
        $config->dbPath();
    }

    /** @return array<string, string> */
    private function validEnv(): array
    {
        return [
            'APP_BASE_URL' => 'http://localhost/',
            'APP_DEBUG' => 'false',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_NAME' => 'x',
            'DB_USER' => 'x',
            'DB_PASS' => '',
            'DB_TABLE_PREFIX' => 'CE_',
            'STORAGE_IMAGES_ORIGINALS' => '/o',
            'STORAGE_IMAGES_GENERATED' => '/g',
            'LOG_PATH' => '/var/log/x.log',
            'TWIG_CACHE' => '/cache',
        ];
    }
}
