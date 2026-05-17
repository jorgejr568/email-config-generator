<?php

declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class TutorialGroup
{
    public function __construct(public int $id, public string $name)
    {
    }
}
