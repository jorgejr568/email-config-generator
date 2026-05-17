<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Domain;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;
use PHPUnit\Framework\TestCase;

final class TutorialTest extends TestCase
{
    public function test_tutorial_holds_slug_name_and_group(): void
    {
        $t = new Tutorial('iphone-imap', 'iPhone (IMAP)', 'mobile');
        self::assertSame('iphone-imap', $t->slug);
        self::assertSame('iPhone (IMAP)', $t->name);
        self::assertSame('mobile', $t->groupSlug);
    }

    public function test_group_holds_slug_and_name(): void
    {
        $g = new TutorialGroup('mobile', 'Mobile');
        self::assertSame('mobile', $g->slug);
        self::assertSame('Mobile', $g->name);
    }
}
