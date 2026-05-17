<?php

declare(strict_types=1);

namespace EmailConfig\Twig;

use EmailConfig\Service\ImageOverlayService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class OverlayExtension extends AbstractExtension
{
    public function __construct(
        private readonly ImageOverlayService $service,
        private readonly string $publicOriginalsUrl,
        private readonly string $baseUrl,
    ) {
    }

    /** @return list<TwigFunction> */
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'overlay',
                fn (string $img, array $strings): string =>
                $this->service->render($img, $strings),
            ),
            new TwigFunction(
                'static_image',
                fn (string $rel): string =>
                rtrim($this->publicOriginalsUrl, '/') . '/' . ltrim($rel, '/'),
            ),
            new TwigFunction(
                'asset',
                fn (string $path): string =>
                rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/'),
            ),
        ];
    }
}
