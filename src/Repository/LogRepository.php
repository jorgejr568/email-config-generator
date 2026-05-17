<?php

declare(strict_types=1);

namespace EmailConfig\Repository;

use PDO;
use PDOException;

class LogRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {
    }

    public function record(string $email, int $tutorialId, string $ip): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO {$this->prefix}log (email, tutorial, data_hora, IP)
             VALUES (:email, :tutorial, :ts, :ip)"
        );
        $stmt->execute([
            'email' => $email,
            'tutorial' => $tutorialId,
            'ts' => date('Y-m-d H:i:s'),
            'ip' => $ip,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findByHash(string $md5Hash): ?int
    {
        // sqlite has no md5(); fall back to PHP-side comparison only if driver lacks it.
        try {
            $stmt = $this->pdo->prepare("SELECT id_log FROM {$this->prefix}log WHERE md5(id_log) = :h LIMIT 1");
            $stmt->execute(['h' => $md5Hash]);
            $id = $stmt->fetchColumn();
            return $id === false ? null : (int) $id;
        } catch (PDOException) {
            $fallback = $this->pdo->prepare("SELECT id_log FROM {$this->prefix}log");
            $fallback->execute();
            $all = $fallback->fetchAll(PDO::FETCH_COLUMN);
            foreach ($all as $candidate) {
                if (md5((string) $candidate) === $md5Hash) {
                    return (int) $candidate;
                }
            }
            return null;
        }
    }
}
