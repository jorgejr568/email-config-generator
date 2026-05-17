<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Repository;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Repository\TutorialRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class TutorialRepositoryTest extends TestCase
{
    private PDO $pdo;
    private TutorialRepository $repo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->exec('CREATE TABLE CE_grupos (id_grupo INTEGER PRIMARY KEY, nome TEXT)');
        $this->pdo->exec('CREATE TABLE CE_tutoriais (id_tutorial INTEGER PRIMARY KEY, nome TEXT, grupo INTEGER, status TEXT)');
        $this->pdo->exec("INSERT INTO CE_grupos VALUES (1,'Mobile'),(2,'Desktop')");
        $this->pdo->exec("INSERT INTO CE_tutoriais VALUES
            (1,'iPhone',1,'OK'),
            (2,'Android Gmail',1,'VERIFICANDO'),
            (3,'BlackBerry',1,'EM_DESENVOLVIMENTO'),
            (4,'Outlook',2,'OK')");
        $this->repo = new TutorialRepository($this->pdo, 'CE_');
    }

    public function test_exists_returns_true_for_known_id(): void
    {
        self::assertTrue($this->repo->exists(1));
        self::assertFalse($this->repo->exists(999));
    }

    public function test_find_returns_tutorial(): void
    {
        $t = $this->repo->find(1);
        self::assertInstanceOf(Tutorial::class, $t);
        self::assertSame('iPhone', $t->name);
        self::assertSame(TutorialStatus::OK, $t->status);
    }

    public function test_find_returns_null_when_missing(): void
    {
        self::assertNull($this->repo->find(999));
    }

    public function test_find_returns_tutorial_regardless_of_published_status(): void
    {
        $t = $this->repo->find(3);
        self::assertNotNull($t);
        self::assertSame(TutorialStatus::EM_DESENVOLVIMENTO, $t->status);
        self::assertFalse($t->isPublished());
    }

    public function test_published_excludes_em_desenvolvimento(): void
    {
        $list = $this->repo->published();
        self::assertCount(3, $list);
        self::assertNotContains(3, array_map(static fn (Tutorial $t) => $t->id, $list));
    }

    public function test_published_in_group_filters_by_group(): void
    {
        $list = $this->repo->publishedInGroup(1);
        self::assertCount(2, $list);
        self::assertSame([1, 2], array_map(static fn (Tutorial $t) => $t->id, $list));
    }
}
