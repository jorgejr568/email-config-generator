<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Service\MobileDetector;
use PHPUnit\Framework\TestCase;

final class MobileDetectorTest extends TestCase
{
    public function test_detects_iphone(): void
    {
        $det = new MobileDetector();
        self::assertTrue($det->isMobile('Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) Mobile/15E148'));
    }

    public function test_detects_android(): void
    {
        $det = new MobileDetector();
        self::assertTrue($det->isMobile('Mozilla/5.0 (Linux; Android 11; Pixel 5) Mobile Safari'));
    }

    public function test_rejects_desktop(): void
    {
        $det = new MobileDetector();
        self::assertFalse($det->isMobile('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari'));
    }

    public function test_empty_user_agent_is_not_mobile(): void
    {
        $det = new MobileDetector();
        self::assertFalse($det->isMobile(''));
    }
}
