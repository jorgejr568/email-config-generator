<?php

declare(strict_types=1);

namespace EmailConfig\Service;

use EmailConfig\Domain\EmailAddress;
use EmailConfig\Domain\Tutorial;
use Twig\Environment;
use Twig\Error\LoaderError;

class TutorialRenderer
{
    public function __construct(private readonly Environment $twig)
    {
    }

    public function render(Tutorial $tutorial, EmailAddress $email): string
    {
        $template = "tutorials/{$tutorial->id}.html.twig";
        try {
            return $this->twig->render($template, [
                'tutorial' => $tutorial,
                'tutorialDir' => (string) $tutorial->id,
                'email' => $email->address,
                'domain' => $email->domain,
                'accountName' => $email->accountName,
                'accountUser' => $email->accountUser,
                'contaId' => $email->contaId,
                'localPart' => $email->localPart,
            ]);
        } catch (LoaderError $e) {
            throw new \RuntimeException("Missing tutorial template: {$template}", previous: $e);
        }
    }
}
