<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Repository;

use EmailConfig\Repository\AnalyticsRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class AnalyticsRepositoryTest extends TestCase
{
    public function test_record_vote_inserts_row(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('CREATE TABLE CE_analytics (id_analytic INTEGER PRIMARY KEY AUTOINCREMENT, id_log INTEGER, funcionou INTEGER)');

        $repo = new AnalyticsRepository($pdo, 'CE_');
        $repo->recordVote(7, true);
        $repo->recordVote(8, false);

        $rows = $pdo->query('SELECT id_log, funcionou FROM CE_analytics ORDER BY id_log')->fetchAll();
        self::assertSame([['id_log' => 7, 'funcionou' => 1], ['id_log' => 8, 'funcionou' => 0]], $rows);
    }
}
