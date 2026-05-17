<?php

declare(strict_types=1);

namespace EmailConfig\Service;

class ImageOverlayService
{
    public function __construct(
        private readonly string $originalsDir,
        private readonly string $generatedDir,
    ) {
    }

    /**
     * @param list<array{text: string, x: int, y: int, font?: int, color?: array{0:int,1:int,2:int}}> $strings
     */
    public function render(string $originalRelativePath, array $strings): string
    {
        $src = rtrim($this->originalsDir, '/') . '/' . ltrim($originalRelativePath, '/');
        if (!is_file($src)) {
            throw new \RuntimeException("Original image not found: {$src}");
        }
        $img = imagecreatefrompng($src);
        if ($img === false) {
            throw new \RuntimeException("Failed to load PNG: {$src}");
        }
        foreach ($strings as $s) {
            $font = $s['font'] ?? 2;
            $color = $s['color'] ?? [0, 0, 0];
            $allocated = imagecolorallocate($img, $color[0], $color[1], $color[2]);
            if ($allocated === false) {
                throw new \RuntimeException('Failed to allocate color');
            }
            imagestring($img, $font, $s['x'], $s['y'], $s['text'], $allocated);
        }

        if (!is_dir($this->generatedDir)) {
            mkdir($this->generatedDir, 0o775, true);
        }
        $tmp = $this->generatedDir . '/tmp-' . bin2hex(random_bytes(8)) . '.png';
        imagepng($img, $tmp);
        imagedestroy($img);

        $data = file_get_contents($tmp);
        unlink($tmp);

        return 'data:image/png;base64,' . base64_encode((string) $data);
    }
}
