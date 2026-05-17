<?php
declare(strict_types=1);

namespace EmailConfig\Service;

final class DomainChecker
{
    /** @var \Closure(string, int, float): mixed */
    private \Closure $opener;

    public function __construct(?callable $opener = null)
    {
        $this->opener = $opener !== null
            ? \Closure::fromCallable($opener)
            : static fn (string $h, int $p, float $t): mixed => @fsockopen($h, $p, $errno, $errstr, $t);
    }

    public function resolves(string $domain): bool
    {
        $fp = ($this->opener)("mbox.{$domain}", 143, 1.0);
        if (\is_resource($fp)) {
            fclose($fp);
            return true;
        }
        return false;
    }
}
