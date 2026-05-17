<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Service\DomainChecker;
use PHPUnit\Framework\TestCase;

final class DomainCheckerTest extends TestCase
{
    public function test_returns_true_when_socket_opens(): void
    {
        $opener = static fn (string $host, int $port, float $timeout): mixed => fopen('php://memory', 'r');
        $checker = new DomainChecker($opener);
        self::assertTrue($checker->resolves('example.com'));
    }

    public function test_returns_false_when_socket_fails(): void
    {
        $opener = static fn (string $host, int $port, float $timeout): mixed => false;
        $checker = new DomainChecker($opener);
        self::assertFalse($checker->resolves('example.com'));
    }

    public function test_passes_mbox_subdomain_and_imap_port(): void
    {
        $seen = [];
        $opener = static function (string $host, int $port, float $timeout) use (&$seen): mixed {
            $seen = [$host, $port, $timeout];
            return fopen('php://memory', 'r');
        };
        (new DomainChecker($opener))->resolves('example.com');
        self::assertSame(['mbox.example.com', 143, 1.0], $seen);
    }
}
