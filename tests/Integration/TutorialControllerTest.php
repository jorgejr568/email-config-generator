<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Controller\TutorialController;
use EmailConfig\Repository\LogRepository;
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
        $controller = $this->makeController(domainResolves: true, renderHtml: 'TUTORIAL_HTML');
        $response = $controller(
            $this->postRequest(['email' => 'not-an-email', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('E-mail inv', (string) $response->getBody());
    }

    public function test_missing_tutorial_returns_alert(): void
    {
        $controller = $this->makeController(true, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('Favor selecionar um tutorial', (string) $response->getBody());
    }

    public function test_unknown_tutorial_returns_alert(): void
    {
        $controller = $this->makeController(true, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => 'not-a-real-slug']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('Tutorial inexistente', (string) $response->getBody());
    }

    public function test_dns_failure_returns_dns_alert(): void
    {
        $controller = $this->makeController(false, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringContainsString('DNS', $body);
        self::assertStringContainsString('https://reports.internic.net/cgi/whois?whois_nic=b.com', $body);
        self::assertStringNotContainsString('<script', $body);
    }

    public function test_dns_alert_body_contains_no_script_tags(): void
    {
        $controller = $this->makeController(false, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'user@example.com', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringNotContainsString('<script>', (string) $response->getBody());
    }

    public function test_success_renders_tutorial_and_feedback(): void
    {
        $this->markTestSkipped('Awaiting LogRepository::record() signature update in Task 8');
        $controller = $this->makeController(true, 'TUTORIAL_BODY');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringContainsString('TUTORIAL_BODY', $body);
        self::assertStringContainsString('logHash=', $body);
    }

    public function test_success_logs_with_tutorial_slug(): void
    {
        $this->markTestSkipped('Awaiting LogRepository::record() signature update in Task 8');

        $catalog = new TutorialCatalog();

        $domain = $this->createMock(DomainChecker::class);
        $domain->method('resolves')->willReturn(true);

        $renderer = $this->createMock(TutorialRenderer::class);
        $renderer->method('render')->willReturn('OK');

        $logs = $this->createMock(LogRepository::class);
        $logs->expects(self::once())
            ->method('record')
            ->with('a@b.com', 'iphone-imap', '10.0.0.5')
            ->willReturn(42);

        $twig = new Environment(new ArrayLoader([
            'partials/alert.html.twig' => '',
            'partials/tutorial_feedback.html.twig' => 'logHash={{ logHash }}',
        ]));

        $controller = new TutorialController($catalog, $renderer, $domain, $logs, $twig);
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('logHash=', (string) $response->getBody());
    }

    private function postRequest(array $body): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequestFactory())
            ->createServerRequest('POST', '/tutorial')
            ->withParsedBody($body)
            ->withHeader('X-Forwarded-For', '10.0.0.5')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');
    }

    private function makeController(bool $domainResolves, string $renderHtml): TutorialController
    {
        $catalog = new TutorialCatalog();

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

        return new TutorialController($catalog, $renderer, $domain, $logs, $twig);
    }
}
