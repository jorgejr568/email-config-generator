<?php

declare(strict_types=1);

namespace EmailConfig\Repository;

use PDO;

class LogRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {
    }

    public function record(string $email, string $tutorialSlug, string $ip): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO {$this->prefix}log (email, tutorial, data_hora, IP)
             VALUES (:email, :tutorial, :ts, :ip)"
        );
        $stmt->execute([
            'email' => $email,
            'tutorial' => $tutorialSlug,
            'ts' => date('Y-m-d H:i:s'),
            'ip' => $ip,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findByHash(string $md5Hash): ?int
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            return $this->findByHashPhpSide($md5Hash);
        }
        $stmt = $this->pdo->prepare("SELECT id_log FROM {$this->prefix}log WHERE md5(id_log) = :h LIMIT 1");
        $stmt->execute(['h' => $md5Hash]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function findByHashPhpSide(string $md5Hash): ?int
    {
        $stmt = $this->pdo->prepare("SELECT id_log FROM {$this->prefix}log");
        $stmt->execute();
        $all = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($all as $candidate) {
            if (md5((string) $candidate) === $md5Hash) {
                return (int) $candidate;
            }
        }
        return null;
    }
}
