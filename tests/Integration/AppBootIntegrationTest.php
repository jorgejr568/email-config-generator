<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Domain\EmailAddress;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Service\TutorialRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class AppBootIntegrationTest extends TestCase
{
    public function test_tutorial_renderer_throws_runtime_exception_for_missing_template(): void
    {
        $twig = new Environment(new ArrayLoader([]));
        $renderer = new TutorialRenderer($twig);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Missing tutorial template/');

        $renderer->render(
            new Tutorial(999, 'absent', 1, TutorialStatus::OK),
            EmailAddress::fromString('a@b.com'),
        );
    }

    public function test_container_factory_throws_for_missing_required_env(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Missing required env var: APP_BASE_URL/');

        $container = \EmailConfig\Bootstrap\ContainerFactory::create([]);
        $container->get(\EmailConfig\Config\Config::class)->baseUrl();
    }

    public function test_app_create_registers_all_three_routes(): void
    {
        $env = [
            'APP_BASE_URL' => 'http://localhost/',
            'APP_DEBUG' => 'false',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_NAME' => 'x',
            'DB_USER' => 'x',
            'DB_PASS' => '',
            'DB_TABLE_PREFIX' => 'CE_',
            'STORAGE_IMAGES_ORIGINALS' => sys_get_temp_dir(),
            'STORAGE_IMAGES_GENERATED' => sys_get_temp_dir(),
            'LOG_PATH' => sys_get_temp_dir() . '/app-boot-test.log',
            'TWIG_CACHE' => sys_get_temp_dir() . '/app-boot-test-twig',
        ];
        $app = \EmailConfig\Bootstrap\App::create($env);

        $routes = $app->getRouteCollector()->getRoutes();
        $patterns = array_map(static fn ($r) => $r->getMethods()[0] . ' ' . $r->getPattern(), $routes);
        sort($patterns);

        self::assertSame(
            ['GET /', 'POST /analytics', 'POST /tutorial'],
            $patterns,
        );
    }
}
