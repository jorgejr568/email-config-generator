<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Domain\EmailAddress;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Service\TutorialRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TutorialRendererTest extends TestCase
{
    public function test_renders_with_email_context(): void
    {
        $twig = new Environment(new ArrayLoader([
            'tutorials/iphone-imap.html.twig' => 'name={{ accountName }} email={{ email }} user={{ accountUser }} tut={{ tutorial.name }} dir={{ tutorialDir }} local={{ localPart }}',
        ]));
        $renderer = new TutorialRenderer($twig);

        $html = $renderer->render(
            new Tutorial('iphone-imap', 'iPhone (IMAP)', 'mobile'),
            EmailAddress::fromString('jorge.junior@example.com'),
        );

        self::assertSame(
            'name=Jorge Junior email=jorge.junior@example.com user=jorge.junior=example.com tut=iPhone (IMAP) dir=iphone-imap local=jorge.junior',
            $html,
        );
    }

    public function test_missing_template_throws(): void
    {
        $twig = new Environment(new ArrayLoader([]));
        $renderer = new TutorialRenderer($twig);
        $this->expectException(\RuntimeException::class);
        $renderer->render(
            new Tutorial('nope', 'absent', 'mobile'),
            EmailAddress::fromString('a@b.com'),
        );
    }

    /** @dataProvider tutorialSlugProvider */
    public function test_renders_real_template(string $slug, string $name, string $groupSlug): void
    {
        $svc = $this->createMock(\EmailConfig\Service\ImageOverlayService::class);
        $svc->method('render')->willReturn('data:image/png;base64,FAKE');

        $twig = new Environment(new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../../templates'));
        $twig->addExtension(new \EmailConfig\Twig\OverlayExtension(
            $svc,
            'http://localhost/originals/',
            'http://localhost/',
        ));

        $renderer = new TutorialRenderer($twig);
        $html = $renderer->render(
            new Tutorial($slug, $name, $groupSlug),
            EmailAddress::fromString('jorge@example.com'),
        );
        self::assertNotSame('', $html);
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    public static function tutorialSlugProvider(): array
    {
        $catalog = new TutorialCatalog();
        return array_map(
            static fn (Tutorial $t) => [$t->slug, $t->name, $t->groupSlug],
            $catalog->all(),
        );
    }
}
