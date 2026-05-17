<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Repository;

use EmailConfig\Domain\TutorialGroup;
use EmailConfig\Repository\GroupRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class GroupRepositoryTest extends TestCase
{
    public function test_all_returns_groups_ordered_by_id(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('CREATE TABLE CE_grupos (id_grupo INTEGER PRIMARY KEY, nome TEXT)');
        $pdo->exec("INSERT INTO CE_grupos VALUES (2,'Desktop'),(1,'Mobile')");

        $repo = new GroupRepository($pdo, 'CE_');
        $groups = $repo->all();

        self::assertCount(2, $groups);
        self::assertInstanceOf(TutorialGroup::class, $groups[0]);
        self::assertSame(1, $groups[0]->id);
        self::assertSame('Mobile', $groups[0]->name);
        self::assertSame(2, $groups[1]->id);
    }
}
