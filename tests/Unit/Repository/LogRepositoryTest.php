<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Repository;

use EmailConfig\Repository\LogRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class LogRepositoryTest extends TestCase
{
    public function test_record_inserts_row_and_returns_id(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('CREATE TABLE CE_log (id_log INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, tutorial TEXT, data_hora TEXT, IP TEXT)');

        $repo = new LogRepository($pdo, 'CE_');
        $id = $repo->record('foo@bar.com', 'iphone-imap', '10.0.0.1');

        self::assertSame(1, $id);
        $row = $pdo->query('SELECT * FROM CE_log')->fetch();
        self::assertSame('foo@bar.com', $row['email']);
        self::assertSame('iphone-imap', (string) $row['tutorial']);
        self::assertSame('10.0.0.1', $row['IP']);
    }

    public function test_find_id_by_md5_hash(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('CREATE TABLE CE_log (id_log INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, tutorial TEXT, data_hora TEXT, IP TEXT)');
        $pdo->exec("INSERT INTO CE_log VALUES (7,'x@y.z','blackberry','2026-01-01 00:00:00','1.1.1.1')");

        $repo = new LogRepository($pdo, 'CE_');
        self::assertSame(7, $repo->findByHash(md5('7')));
        self::assertNull($repo->findByHash('does-not-exist'));
    }

    public function test_find_by_hash_with_sqlite_uses_php_side_scan(): void
    {
        // sqlite has no md5() function, so the implementation must route through the PHP-side path.
        // This test exercises that path explicitly (was implicit before).
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('CREATE TABLE CE_log (id_log INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, tutorial TEXT, data_hora TEXT, IP TEXT)');
        $pdo->exec("INSERT INTO CE_log VALUES (42,'foo@bar.com','iphone-imap','2026-01-01 00:00:00','127.0.0.1')");

        $repo = new LogRepository($pdo, 'CE_');
        self::assertSame('sqlite', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        self::assertSame(42, $repo->findByHash(md5('42')));
    }
}
