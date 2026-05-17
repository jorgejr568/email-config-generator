<?php

declare(strict_types=1);

namespace EmailConfig\Bootstrap;

use DI\Container;
use DI\ContainerBuilder;
use EmailConfig\Config\Config;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use PDO;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class ContainerFactory
{
    /** @param array<string, string> $env */
    public static function create(array $env, ?string $appRoot = null): Container
    {
        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);
        $builder->addDefinitions([
            Config::class => static fn () => new Config($env, $appRoot),
            PDO::class => static function (Config $c): PDO {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $c->dbHost(),
                    $c->dbPort(),
                    $c->dbName()
                );
                return new PDO($dsn, $c->dbUser(), $c->dbPass(), [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            },
            Environment::class => static function (Config $c, \EmailConfig\Service\ImageOverlayService $svc): Environment {
                $loader = new FilesystemLoader(__DIR__ . '/../../templates');
                $cache = $c->debug() ? false : $c->twigCache();
                if (is_string($cache) && !is_dir($cache)) {
                    mkdir($cache, 0o775, true);
                }
                $twig = new Environment($loader, [
                    'cache' => $cache,
                    'autoescape' => 'html',
                    'strict_variables' => true,
                ]);
                $twig->addExtension(new \EmailConfig\Twig\OverlayExtension(
                    $svc,
                    rtrim($c->baseUrl(), '/') . '/assets/originals/',
                    $c->baseUrl(),
                ));
                return $twig;
            },
            \Slim\Csrf\Guard::class => static function (\Psr\Container\ContainerInterface $c): \Slim\Csrf\Guard {
                if (session_status() !== PHP_SESSION_ACTIVE) {
                    session_start();
                }
                $responseFactory = (new \Slim\Psr7\Factory\ResponseFactory());
                return new \Slim\Csrf\Guard($responseFactory);
            },
            LoggerInterface::class => static function (Config $c): LoggerInterface {
                $logPath = $c->logPath();
                $logDir = dirname($logPath);
                if (!is_dir($logDir)) {
                    mkdir($logDir, 0o775, true);
                }
                $log = new Logger('app');
                $log->pushHandler(new StreamHandler($logPath, Logger::DEBUG));
                return $log;
            },
            \EmailConfig\Repository\TutorialRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\TutorialRepository($p, $c->dbTablePrefix()),
            \EmailConfig\Repository\GroupRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\GroupRepository($p, $c->dbTablePrefix()),
            \EmailConfig\Repository\LogRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\LogRepository($p, $c->dbTablePrefix()),
            \EmailConfig\Repository\AnalyticsRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\AnalyticsRepository($p, $c->dbTablePrefix()),
            \EmailConfig\Service\ImageOverlayService::class => static fn (Config $c) =>
                new \EmailConfig\Service\ImageOverlayService($c->originalsPath(), $c->generatedPath()),
            \EmailConfig\Service\DomainChecker::class => static fn () =>
                new \EmailConfig\Service\DomainChecker(),
            \EmailConfig\Service\MobileDetector::class => static fn () =>
                new \EmailConfig\Service\MobileDetector(),
            \EmailConfig\Controller\HomeController::class => static fn (
                \EmailConfig\Repository\TutorialRepository $t,
                \EmailConfig\Repository\GroupRepository $g,
                \EmailConfig\Service\MobileDetector $m,
                \Twig\Environment $twig,
                Config $c,
            ) => new \EmailConfig\Controller\HomeController(
                $t,
                $g,
                $m,
                $twig,
                $c->baseUrl(),
            ),
            \EmailConfig\Controller\TutorialController::class => \DI\autowire(),
            \EmailConfig\Controller\AnalyticsController::class => \DI\autowire(),
            \EmailConfig\Service\TutorialRenderer::class => \DI\autowire(),
        ]);
        return $builder->build();
    }
}
