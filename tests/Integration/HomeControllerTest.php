<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Controller\HomeController;
use EmailConfig\Service\MobileDetector;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class HomeControllerTest extends TestCase
{
    public function test_renders_home_with_groups_for_desktop(): void
    {
        $catalog = new TutorialCatalog();
        $detector = $this->createMock(MobileDetector::class);
        $detector->method('isMobile')->willReturn(false);

        $twig = new Environment(new ArrayLoader([
            'home.html.twig' => 'groups={{ groups|length }} hasIphone={{ "iphone-imap" in tutorialsByGroup["mobile"]|map(t => t.slug) ? "yes" : "no" }} email={{ selectedEmail }} selected={{ selectedTutorialSlug }}',
        ]));

        $controller = new HomeController($catalog, $detector, $twig, 'http://localhost');
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/?tutorial=iphone-imap&email=foo@bar.com')
            ->withQueryParams(['tutorial' => 'iphone-imap', 'email' => 'foo@bar.com'])
            ->withHeader('User-Agent', 'Macintosh')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');

        $response = $controller(
            $request,
            (new ResponseFactory())->createResponse(),
        );

        $body = (string) $response->getBody();
        self::assertStringContainsString('groups=3', $body);
        self::assertStringContainsString('hasIphone=yes', $body);
        self::assertStringContainsString('email=foo@bar.com', $body);
        self::assertStringContainsString('selected=iphone-imap', $body);
    }

    public function test_renders_flat_tutorial_list_for_mobile(): void
    {
        $catalog = new TutorialCatalog();
        $detector = $this->createMock(MobileDetector::class);
        $detector->method('isMobile')->willReturn(true);

        $twig = new Environment(new ArrayLoader([
            'home.html.twig' => 'mobile={{ isMobile ? "yes" : "no" }} count={{ tutorials|length }} hasBlackberry={{ "blackberry" in tutorials|map(t => t.slug) ? "yes" : "no" }}',
        ]));

        $controller = new HomeController($catalog, $detector, $twig, 'http://localhost');
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/')
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) Mobile/15E148')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');

        $response = $controller($request, (new ResponseFactory())->createResponse());

        $body = (string) $response->getBody();
        self::assertStringContainsString('mobile=yes', $body);
        self::assertStringContainsString('count=22', $body);
        self::assertStringContainsString('hasBlackberry=yes', $body);
    }
}
