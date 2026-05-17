<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Twig;

use EmailConfig\Service\ImageOverlayService;
use EmailConfig\Twig\OverlayExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class OverlayExtensionTest extends TestCase
{
    public function test_overlay_function_calls_service_and_returns_uri(): void
    {
        $service = $this->createMock(ImageOverlayService::class);
        $service->expects(self::once())
            ->method('render')
            ->with('Img1.png', [['text' => 'foo', 'x' => 1, 'y' => 2]])
            ->willReturn('data:image/png;base64,XYZ');

        $twig = new Environment(new ArrayLoader([
            'view' => '{{ overlay("Img1.png", [{text: "foo", x: 1, y: 2}]) }}',
        ]));
        $twig->addExtension(new OverlayExtension($service, 'http://localhost/assets/originals/', 'http://localhost/'));

        self::assertSame('data:image/png;base64,XYZ', $twig->render('view'));
    }

    public function test_static_image_returns_public_url(): void
    {
        $service = $this->createMock(ImageOverlayService::class);
        $twig = new Environment(new ArrayLoader([
            'view' => '{{ static_image("3/img1.png") }}',
        ]));
        $twig->addExtension(new OverlayExtension($service, 'http://localhost/assets/originals/', 'http://localhost/'));

        self::assertSame('http://localhost/assets/originals/3/img1.png', $twig->render('view'));
    }

    public function test_asset_returns_base_url_path(): void
    {
        $service = $this->createMock(ImageOverlayService::class);
        $twig = new Environment(new ArrayLoader([
            'view' => '{{ asset("assets/foo.css") }}',
        ]));
        $twig->addExtension(new OverlayExtension($service, 'http://localhost/assets/originals/', 'http://localhost/'));

        self::assertSame('http://localhost/assets/foo.css', $twig->render('view'));
    }
}
