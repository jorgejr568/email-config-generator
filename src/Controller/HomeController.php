<?php

declare(strict_types=1);

namespace EmailConfig\Controller;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Service\MobileDetector;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class HomeController
{
    public function __construct(
        private readonly TutorialCatalog $catalog,
        private readonly MobileDetector $detector,
        private readonly Environment $twig,
        private readonly string $baseUrl,
    ) {
    }

    public function __invoke(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $query = $req->getQueryParams();
        $ua = $req->getHeaderLine('User-Agent');
        $isMobile = $this->detector->isMobile($ua);

        $groups = $this->catalog->groups();
        $tutorialsByGroup = [];
        foreach ($groups as $g) {
            $tutorialsByGroup[$g->slug] = $this->catalog->tutorialsInGroup($g->slug);
        }

        $html = $this->twig->render('home.html.twig', [
            'base_url' => rtrim($this->baseUrl, '/'),
            'isMobile' => $isMobile,
            'groups' => $groups,
            'tutorialsByGroup' => $tutorialsByGroup,
            'tutorials' => $isMobile ? $this->catalog->all() : [],
            'selectedTutorialSlug' => (string) ($query['tutorial'] ?? ''),
            'selectedEmail' => (string) ($query['email'] ?? ''),
            'csrf' => [
                'name' => (string) $req->getAttribute('csrf_name'),
                'value' => (string) $req->getAttribute('csrf_value'),
            ],
        ]);
        $res->getBody()->write($html);
        return $res->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
