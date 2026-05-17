<?php

declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class Tutorial
{
    public function __construct(
        public int $id,
        public string $name,
        public int $groupId,
        public TutorialStatus $status,
    ) {
    }

    public function isPublished(): bool
    {
        return $this->status->isPublished();
    }
}
