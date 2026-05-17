<?php
declare(strict_types=1);

namespace EmailConfig\Repository;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use PDO;

final class TutorialRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {}

    public function exists(int $id): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM {$this->prefix}tutoriais WHERE id_tutorial = :id");
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function find(int $id): ?Tutorial
    {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->prefix}tutoriais WHERE id_tutorial = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    /** @return list<Tutorial> */
    public function published(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->prefix}tutoriais WHERE status IN ('OK','VERIFICANDO') ORDER BY grupo, id_tutorial"
        );
        $stmt->execute();
        return array_map($this->hydrate(...), $stmt->fetchAll());
    }

    /** @return list<Tutorial> */
    public function publishedInGroup(int $groupId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->prefix}tutoriais WHERE status IN ('OK','VERIFICANDO') AND grupo = :g ORDER BY id_tutorial"
        );
        $stmt->execute(['g' => $groupId]);
        return array_map($this->hydrate(...), $stmt->fetchAll());
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Tutorial
    {
        return new Tutorial(
            (int) $row['id_tutorial'],
            (string) $row['nome'],
            (int) $row['grupo'],
            TutorialStatus::from((string) $row['status']),
        );
    }
}
