<?php

declare(strict_types=1);

namespace EmailConfig\Controller;

use EmailConfig\Repository\GroupRepository;
use EmailConfig\Repository\TutorialRepository;
use EmailConfig\Service\MobileDetector;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class HomeController
{
    public function __construct(
        private readonly TutorialRepository $tutorials,
        private readonly GroupRepository $groups,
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

        $groups = $this->groups->all();
        $tutorialsByGroup = [];
        foreach ($groups as $g) {
            $tutorialsByGroup[$g->id] = $this->tutorials->publishedInGroup($g->id);
        }

        $html = $this->twig->render('home.html.twig', [
            'base_url' => rtrim($this->baseUrl, '/'),
            'isMobile' => $isMobile,
            'groups' => $groups,
            'tutorialsByGroup' => $tutorialsByGroup,
            'tutorials' => $isMobile ? $this->tutorials->published() : [],
            'selectedTutorialId' => isset($query['tutorial']) ? (int) $query['tutorial'] : null,
            'selectedEmail' => (string) ($query['email'] ?? ''),
            'csrf' => [
                'nameKey' => (string) $req->getAttribute('csrf_name_key'),
                'valueKey' => (string) $req->getAttribute('csrf_value_key'),
                'name' => (string) $req->getAttribute('csrf_name'),
                'value' => (string) $req->getAttribute('csrf_value'),
            ],
        ]);
        $res->getBody()->write($html);
        return $res->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
