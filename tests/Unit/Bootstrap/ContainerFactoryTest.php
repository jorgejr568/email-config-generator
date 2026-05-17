<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Bootstrap;

use EmailConfig\Bootstrap\ContainerFactory;
use EmailConfig\Config\Config;
use PHPUnit\Framework\TestCase;
use Twig\Environment;

final class ContainerFactoryTest extends TestCase
{
    public function test_builds_container_with_core_bindings(): void
    {
        $container = ContainerFactory::create(self::envArray());

        self::assertInstanceOf(Config::class, $container->get(Config::class));
        self::assertInstanceOf(Environment::class, $container->get(Environment::class));
        self::assertInstanceOf(\EmailConfig\Catalog\TutorialCatalog::class, $container->get(\EmailConfig\Catalog\TutorialCatalog::class));
    }

    /** @return array<string, string> */
    private static function envArray(): array
    {
        return [
            'APP_BASE_URL' => 'http://localhost/',
            'APP_DEBUG' => 'true',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_NAME' => 'x',
            'DB_USER' => 'x',
            'DB_PASS' => '',
            'DB_TABLE_PREFIX' => 'CE_',
            'STORAGE_IMAGES_ORIGINALS' => sys_get_temp_dir(),
            'STORAGE_IMAGES_GENERATED' => sys_get_temp_dir(),
            'LOG_PATH' => sys_get_temp_dir() . '/app.log',
            'TWIG_CACHE' => sys_get_temp_dir() . '/twig',
        ];
    }
}
