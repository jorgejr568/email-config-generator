<?php

declare(strict_types=1);

namespace EmailConfig\Controller;

use EmailConfig\Repository\AnalyticsRepository;
use EmailConfig\Repository\LogRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AnalyticsController
{
    public function __construct(
        private readonly LogRepository $logs,
        private readonly AnalyticsRepository $analytics,
    ) {
    }

    public function __invoke(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $body = (array) $req->getParsedBody();
        $hash = (string) ($body['log'] ?? '');
        $worked = ((string) ($body['f'] ?? '')) === 'true';

        $logId = $this->logs->findByHash($hash);
        if ($logId === null) {
            return $res->withStatus(404);
        }
        $this->analytics->recordVote($logId, $worked);
        return $res->withStatus(204);
    }
}
