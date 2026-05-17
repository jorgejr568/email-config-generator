<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Controller\TutorialController;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Repository\LogRepository;
use EmailConfig\Repository\TutorialRepository;
use EmailConfig\Service\DomainChecker;
use EmailConfig\Service\TutorialRenderer;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TutorialControllerTest extends TestCase
{
    public function test_invalid_email_returns_alert(): void
    {
        $controller = $this->makeController(
            tutorialExists: true,
            domainResolves: true,
            renderHtml: 'TUTORIAL_HTML',
        );

        $response = $controller(
            $this->postRequest(['email' => 'not-an-email', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );

        self::assertStringContainsString('E-mail inv', (string) $response->getBody());
    }

    public function test_missing_tutorial_returns_alert(): void
    {
        $controller = $this->makeController(true, true, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('Favor selecionar um tutorial', (string) $response->getBody());
    }

    public function test_unknown_tutorial_returns_alert(): void
    {
        $controller = $this->makeController(false, true, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => '999']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('Tutorial inexistente', (string) $response->getBody());
    }

    public function test_dns_failure_returns_dns_alert(): void
    {
        $controller = $this->makeController(true, false, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringContainsString('DNS', $body);
        // Structured-alert assertions: domain rendered escaped (no <a> tags from the controller)
        self::assertStringContainsString('http://reports.internic.net/cgi/whois?whois_nic=b.com', $body);
        self::assertStringNotContainsString('<script', $body);
    }

    public function test_dns_alert_body_contains_no_script_tags(): void
    {
        $controller = $this->makeController(true, false, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'user@example.com', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringNotContainsString('<script>', $body);
    }

    public function test_success_renders_tutorial_and_feedback(): void
    {
        $controller = $this->makeController(true, true, 'TUTORIAL_BODY');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringContainsString('TUTORIAL_BODY', $body);
        self::assertStringContainsString('logHash=', $body);
    }

    private function postRequest(array $body): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequestFactory())
            ->createServerRequest('POST', '/tutorial')
            ->withParsedBody($body)
            ->withHeader('X-Forwarded-For', '10.0.0.5')
            ->withAttribute('csrf_name_key', 'csrf_name')
            ->withAttribute('csrf_value_key', 'csrf_value')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');
    }

    private function makeController(bool $tutorialExists, bool $domainResolves, string $renderHtml): TutorialController
    {
        $tutRepo = $this->createMock(TutorialRepository::class);
        $tutRepo->method('exists')->willReturn($tutorialExists);
        $tutRepo->method('find')->willReturn(new Tutorial(4, 'iPhone', 1, TutorialStatus::OK));

        $domain = $this->createMock(DomainChecker::class);
        $domain->method('resolves')->willReturn($domainResolves);

        $renderer = $this->createMock(TutorialRenderer::class);
        $renderer->method('render')->willReturn($renderHtml);

        $logs = $this->createMock(LogRepository::class);
        $logs->method('record')->willReturn(42);

        // The alert stub mirrors the field set of templates/partials/alert.html.twig.
        // Update both files together if alert grows a new field.
        $twig = new Environment(new ArrayLoader([
            'partials/alert.html.twig' => '{{ message }}{% if reasons %}{% for r in reasons %}{{ r.href }} {{ r.label }} {% endfor %}{% endif %}{% if footer %}{{ footer.text }} {{ footer.href }} {{ footer.label }}{% endif %}',
            'partials/tutorial_feedback.html.twig' => 'logHash={{ logHash }}',
        ]));

        return new TutorialController($tutRepo, $renderer, $domain, $logs, $twig);
    }
}
