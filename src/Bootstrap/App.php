<?php

declare(strict_types=1);

namespace EmailConfig\Bootstrap;

use EmailConfig\Controller\AnalyticsController;
use EmailConfig\Controller\HomeController;
use EmailConfig\Controller\TutorialController;
use Slim\App as SlimApp;
use Slim\Factory\AppFactory;

final class App
{
    /** @param array<string, string> $env */
    public static function create(array $env, ?string $appRoot = null): SlimApp
    {
        $container = ContainerFactory::create($env, $appRoot);
        AppFactory::setContainer($container);
        $app = AppFactory::create();

        $app->addRoutingMiddleware();
        $app->addErrorMiddleware(
            displayErrorDetails: ($env['APP_DEBUG'] ?? 'false') === 'true',
            logErrors: true,
            logErrorDetails: true,
        );
        $app->addBodyParsingMiddleware();

        $app->get('/', HomeController::class);
        $app->post('/tutorial', TutorialController::class);
        $app->post('/analytics', AnalyticsController::class);

        return $app;
    }
}
