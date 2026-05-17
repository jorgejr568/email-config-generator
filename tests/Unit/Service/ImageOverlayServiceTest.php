<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Service\ImageOverlayService;
use PHPUnit\Framework\TestCase;

final class ImageOverlayServiceTest extends TestCase
{
    private string $tmpDir;
    private string $originalsDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/eco-overlay-' . uniqid();
        $this->originalsDir = $this->tmpDir . '/originals';
        mkdir($this->originalsDir, 0o777, true);

        $img = imagecreatetruecolor(100, 50);
        imagefilledrectangle($img, 0, 0, 100, 50, imagecolorallocate($img, 255, 255, 255));
        imagepng($img, $this->originalsDir . '/Img1.png');
        imagedestroy($img);
    }

    protected function tearDown(): void
    {
        @unlink($this->originalsDir . '/Img1.png');
        @rmdir($this->originalsDir);
        @rmdir($this->tmpDir);
    }

    public function test_returns_base64_data_uri(): void
    {
        $svc = new ImageOverlayService($this->originalsDir, $this->tmpDir);
        $uri = $svc->render('Img1.png', [
            ['text' => 'hello', 'x' => 5, 'y' => 5],
        ]);

        self::assertStringStartsWith('data:image/png;base64,', $uri);
        $decoded = base64_decode(substr($uri, strlen('data:image/png;base64,')), true);
        self::assertNotFalse($decoded);
        self::assertNotEmpty($decoded);
        self::assertSame("\x89PNG", substr($decoded, 0, 4));
    }

    public function test_missing_original_throws(): void
    {
        $svc = new ImageOverlayService($this->originalsDir, $this->tmpDir);
        $this->expectException(\RuntimeException::class);
        $svc->render('nope.png', []);
    }
}
