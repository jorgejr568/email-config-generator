<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Controller\HomeController;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Repository\GroupRepository;
use EmailConfig\Repository\TutorialRepository;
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
        $groupRepo = $this->createMock(GroupRepository::class);
        $groupRepo->method('all')->willReturn([
            new TutorialGroup(1, 'Mobile'),
            new TutorialGroup(2, 'Desktop'),
        ]);
        $tutRepo = $this->createMock(TutorialRepository::class);
        $tutRepo->method('publishedInGroup')->willReturnCallback(
            static fn (int $g) => $g === 1
                ? [new Tutorial(10, 'iPhone', 1, TutorialStatus::OK)]
                : [new Tutorial(20, 'Outlook', 2, TutorialStatus::OK)],
        );
        $tutRepo->method('published')->willReturn([]);

        $detector = $this->createMock(MobileDetector::class);
        $detector->method('isMobile')->willReturn(false);

        $twig = new Environment(new ArrayLoader([
            'home.html.twig' => 'groups={{ groups|length }} iPhoneListed={{ "iPhone" in tutorialsByGroup[1]|map(t => t.name) ? "yes" : "no" }} email={{ selectedEmail }} selected={{ selectedTutorialId }}',
        ]));

        $controller = new HomeController($tutRepo, $groupRepo, $detector, $twig, 'http://localhost');
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/?tutorial=10&email=foo@bar.com')
            ->withQueryParams(['tutorial' => '10', 'email' => 'foo@bar.com'])
            ->withHeader('User-Agent', 'Macintosh')
            ->withAttribute('csrf_name_key', 'csrf_name')
            ->withAttribute('csrf_value_key', 'csrf_value')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');
        $response = $controller(
            $request,
            (new ResponseFactory())->createResponse(),
        );

        $body = (string) $response->getBody();
        self::assertStringContainsString('groups=2', $body);
        self::assertStringContainsString('iPhoneListed=yes', $body);
        self::assertStringContainsString('email=foo@bar.com', $body);
        self::assertStringContainsString('selected=10', $body);
    }

    public function test_renders_flat_tutorial_list_for_mobile(): void
    {
        $groupRepo = $this->createMock(GroupRepository::class);
        $groupRepo->method('all')->willReturn([]);

        $tutRepo = $this->createMock(TutorialRepository::class);
        $tutRepo->method('published')->willReturn([
            new Tutorial(10, 'iPhone', 1, TutorialStatus::OK),
            new Tutorial(20, 'Android Gmail', 1, TutorialStatus::OK),
        ]);

        $detector = $this->createMock(MobileDetector::class);
        $detector->method('isMobile')->willReturn(true);

        $twig = new Environment(new ArrayLoader([
            'home.html.twig' => 'mobile={{ isMobile ? "yes" : "no" }} groups={{ groups|length }} flat={{ tutorials|map(t => t.name)|join(",") }}',
        ]));

        $controller = new HomeController($tutRepo, $groupRepo, $detector, $twig, 'http://localhost');
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/')
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) Mobile/15E148')
            ->withAttribute('csrf_name_key', 'csrf_name')
            ->withAttribute('csrf_value_key', 'csrf_value')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');

        $response = $controller($request, (new ResponseFactory())->createResponse());

        $body = (string) $response->getBody();
        self::assertStringContainsString('mobile=yes', $body);
        self::assertStringContainsString('groups=0', $body);
        self::assertStringContainsString('flat=iPhone,Android Gmail', $body);
    }
}
