<?php

declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class EmailAddress
{
    private function __construct(
        public string $address,
        public string $localPart,
        public string $domain,
        public string $accountName,
        public string $accountUser,
        public string $contaId,
    ) {
    }

    public static function fromString(string $raw): self
    {
        $normalised = strtolower(trim($raw));
        if (!filter_var($normalised, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("Invalid email: {$raw}");
        }
        [$local, $domain] = explode('@', $normalised, 2);
        $accountName = ucwords(str_replace(['_', '.', '-'], ' ', $local));
        $accountUser = "{$local}={$domain}";
        $sld = strtok($domain, '.') ?: $domain;
        $contaId = "{$sld} - {$normalised}";

        return new self($normalised, $local, $domain, $accountName, $accountUser, $contaId);
    }
}
