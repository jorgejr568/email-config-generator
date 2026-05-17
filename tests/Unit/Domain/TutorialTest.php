<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Domain;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;
use EmailConfig\Domain\TutorialStatus;
use PHPUnit\Framework\TestCase;

final class TutorialTest extends TestCase
{
    public function test_tutorial_is_published_when_status_is_ok_or_verificando(): void
    {
        $t1 = new Tutorial(1, 'iPhone', 3, TutorialStatus::OK);
        $t2 = new Tutorial(2, 'Android', 3, TutorialStatus::VERIFICANDO);
        $t3 = new Tutorial(3, 'BB', 3, TutorialStatus::EM_DESENVOLVIMENTO);

        self::assertTrue($t1->isPublished());
        self::assertTrue($t2->isPublished());
        self::assertFalse($t3->isPublished());
    }

    public function test_group_holds_id_and_name(): void
    {
        $g = new TutorialGroup(5, 'Mobile');
        self::assertSame(5, $g->id);
        self::assertSame('Mobile', $g->name);
    }
}
