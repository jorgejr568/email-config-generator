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
                if ($c->dbDriver() === 'sqlite') {
                    $dbPath = $c->dbPath();
                    $dbDir = dirname($dbPath);
                    if (!is_dir($dbDir)) {
                        mkdir($dbDir, 0o775, true);
                    }
                    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);
                    $pdo->exec('PRAGMA foreign_keys = ON');
                    return $pdo;
                }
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
                $guard = new \Slim\Csrf\Guard($responseFactory);
                // Reuse the same token for the whole session so the home form's
                // hidden inputs stay valid across multiple submissions without
                // any client-side rotation dance.
                $guard->setPersistentTokenMode(true);
                return $guard;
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
            \EmailConfig\Catalog\TutorialCatalog::class => static fn () =>
                new \EmailConfig\Catalog\TutorialCatalog(),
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
                \EmailConfig\Catalog\TutorialCatalog $catalog,
                \EmailConfig\Service\MobileDetector $m,
                \Twig\Environment $twig,
                Config $c,
            ) => new \EmailConfig\Controller\HomeController(
                $catalog,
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
