<?php

declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class Tutorial
{
    public function __construct(
        public string $slug,
        public string $name,
        public string $groupSlug,
    ) {
    }
}
