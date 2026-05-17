<?php
declare(strict_types=1);

namespace EmailConfig\Repository;

use EmailConfig\Domain\TutorialGroup;
use PDO;

final class GroupRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {}

    /** @return list<TutorialGroup> */
    public function all(): array
    {
        $stmt = $this->pdo->prepare("SELECT id_grupo, nome FROM {$this->prefix}grupos ORDER BY id_grupo");
        $stmt->execute();
        return array_map(
            static fn (array $r) => new TutorialGroup((int) $r['id_grupo'], (string) $r['nome']),
            $stmt->fetchAll(),
        );
    }
}
