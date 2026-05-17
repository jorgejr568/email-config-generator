<?php

declare(strict_types=1);

namespace EmailConfig\Domain;

enum TutorialStatus: string
{
    case OK = 'OK';
    case VERIFICANDO = 'VERIFICANDO';
    case EM_DESENVOLVIMENTO = 'EM_DESENVOLVIMENTO';
    case INDISPONIVEL = 'INDISPONIVEL';

    public function isPublished(): bool
    {
        return $this === self::OK || $this === self::VERIFICANDO;
    }
}
