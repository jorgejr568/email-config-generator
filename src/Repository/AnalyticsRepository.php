<?php
declare(strict_types=1);

namespace EmailConfig\Repository;

use PDO;

final class AnalyticsRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {}

    public function recordVote(int $logId, bool $worked): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO {$this->prefix}analytics (id_log, funcionou) VALUES (:id, :f)"
        );
        $stmt->execute(['id' => $logId, 'f' => $worked ? 1 : 0]);
    }
}
