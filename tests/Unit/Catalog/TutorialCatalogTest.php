<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Catalog;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;
use PHPUnit\Framework\TestCase;

final class TutorialCatalogTest extends TestCase
{
    public function test_all_returns_22_tutorials(): void
    {
        $catalog = new TutorialCatalog();
        self::assertCount(22, $catalog->all());
    }

    public function test_groups_returns_three_groups_in_canonical_order(): void
    {
        $catalog = new TutorialCatalog();
        $slugs = array_map(static fn (TutorialGroup $g) => $g->slug, $catalog->groups());
        self::assertSame(['mobile', 'desktop', 'webmail'], $slugs);
    }

    public function test_find_by_slug_returns_tutorial(): void
    {
        $catalog = new TutorialCatalog();
        $t = $catalog->findBySlug('iphone-imap');
        self::assertInstanceOf(Tutorial::class, $t);
        self::assertSame('iPhone (IMAP)', $t->name);
        self::assertSame('mobile', $t->groupSlug);
    }

    public function test_find_by_slug_returns_null_when_missing(): void
    {
        $catalog = new TutorialCatalog();
        self::assertNull($catalog->findBySlug('not-a-real-slug'));
    }

    public function test_tutorials_in_group_filters_by_group_slug(): void
    {
        $catalog = new TutorialCatalog();
        $mobile = $catalog->tutorialsInGroup('mobile');
        $slugs = array_map(static fn (Tutorial $t) => $t->slug, $mobile);
        self::assertContains('blackberry', $slugs);
        self::assertContains('iphone-imap', $slugs);
        self::assertContains('android-4-1', $slugs);
        self::assertNotContains('outlook-2010', $slugs);
    }

    public function test_tutorials_in_group_returns_empty_for_unknown_group(): void
    {
        $catalog = new TutorialCatalog();
        self::assertSame([], $catalog->tutorialsInGroup('does-not-exist'));
    }

    public function test_every_tutorial_has_a_known_group(): void
    {
        $catalog = new TutorialCatalog();
        $groupSlugs = array_map(static fn (TutorialGroup $g) => $g->slug, $catalog->groups());
        foreach ($catalog->all() as $tutorial) {
            self::assertContains(
                $tutorial->groupSlug,
                $groupSlugs,
                "Tutorial '{$tutorial->slug}' references unknown group '{$tutorial->groupSlug}'",
            );
        }
    }
}
