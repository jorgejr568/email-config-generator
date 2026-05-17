<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Domain\EmailAddress;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Service\TutorialRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TutorialRendererTest extends TestCase
{
    public function test_renders_with_email_context(): void
    {
        $twig = new Environment(new ArrayLoader([
            'tutorials/4.html.twig' => 'name={{ accountName }} email={{ email }} user={{ accountUser }} tut={{ tutorial.name }} dir={{ tutorialDir }} local={{ localPart }}',
        ]));
        $renderer = new TutorialRenderer($twig);

        $html = $renderer->render(
            new Tutorial(4, 'iPhone', 1, TutorialStatus::OK),
            EmailAddress::fromString('jorge.junior@example.com'),
        );

        self::assertSame(
            'name=Jorge Junior email=jorge.junior@example.com user=jorge.junior=example.com tut=iPhone dir=4 local=jorge.junior',
            $html,
        );
    }

    public function test_missing_template_throws(): void
    {
        $twig = new Environment(new ArrayLoader([]));
        $renderer = new TutorialRenderer($twig);
        $this->expectException(\RuntimeException::class);
        $renderer->render(
            new Tutorial(999, 'nope', 1, TutorialStatus::OK),
            EmailAddress::fromString('a@b.com'),
        );
    }

    /** @dataProvider tutorialIdProvider */
    public function test_renders_real_template(int $id): void
    {
        $svc = $this->createMock(\EmailConfig\Service\ImageOverlayService::class);
        $svc->method('render')->willReturn('data:image/png;base64,FAKE');

        $twig = new Environment(new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../../templates'));
        $twig->addExtension(new \EmailConfig\Twig\OverlayExtension($svc, 'http://localhost/originals/', 'http://localhost/'));

        $renderer = new TutorialRenderer($twig);
        $html = $renderer->render(
            new Tutorial($id, "name-{$id}", 1, TutorialStatus::OK),
            EmailAddress::fromString('jorge@example.com'),
        );
        self::assertNotSame('', $html);
    }

    /** @return list<array{0: int}> */
    public static function tutorialIdProvider(): array
    {
        return array_map(static fn (int $i) => [$i], range(1, 22));
    }
}
