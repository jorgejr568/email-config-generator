<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Domain;

use EmailConfig\Domain\EmailAddress;
use PHPUnit\Framework\TestCase;

final class EmailAddressTest extends TestCase
{
    public function test_parses_email_into_components(): void
    {
        $e = EmailAddress::fromString('jorge.junior@example.com.br');

        self::assertSame('jorge.junior@example.com.br', $e->address);
        self::assertSame('jorge.junior', $e->localPart);
        self::assertSame('example.com.br', $e->domain);
        self::assertSame('Jorge Junior', $e->accountName);
        self::assertSame('jorge.junior=example.com.br', $e->accountUser);
        self::assertSame('example - jorge.junior@example.com.br', $e->contaId);
    }

    public function test_trims_and_lowercases_input(): void
    {
        $e = EmailAddress::fromString('  Foo_Bar@Example.COM ');
        self::assertSame('foo_bar@example.com', $e->address);
        self::assertSame('Foo Bar', $e->accountName);
    }

    public function test_rejects_invalid_email(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        EmailAddress::fromString('not-an-email');
    }
}
