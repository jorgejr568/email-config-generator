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
            'tutorials/4.html.twig' => 'name={{ accountName }} email={{ email }} user={{ accountUser }} tut={{ tutorial.name }} dir={{ tutorialDir }}',
        ]));
        $renderer = new TutorialRenderer($twig);

        $html = $renderer->render(
            new Tutorial(4, 'iPhone', 1, TutorialStatus::OK),
            EmailAddress::fromString('jorge.junior@example.com'),
        );

        self::assertSame(
            'name=Jorge Junior email=jorge.junior@example.com user=jorge.junior=example.com tut=iPhone dir=4',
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

    public function test_renders_real_blackberry_template_with_full_twig_env(): void
    {
        $twig = new Environment(new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../../templates'));
        $renderer = new TutorialRenderer($twig);

        $html = $renderer->render(
            new Tutorial(1, 'BlackBerry', 1, TutorialStatus::OK),
            EmailAddress::fromString('jorge@example.com'),
        );
        self::assertStringContainsString('mbox.example.com', $html);
        self::assertStringContainsString('jorge=example.com', $html);
    }
}
