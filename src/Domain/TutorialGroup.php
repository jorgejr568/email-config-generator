<?php

declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class TutorialGroup
{
    public function __construct(
        public string $slug,
        public string $name,
    ) {
    }
}
