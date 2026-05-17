<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Controller\AnalyticsController;
use EmailConfig\Repository\AnalyticsRepository;
use EmailConfig\Repository\LogRepository;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class AnalyticsControllerTest extends TestCase
{
    public function test_records_vote_when_hash_resolves(): void
    {
        $logs = $this->createMock(LogRepository::class);
        $logs->expects(self::once())->method('findByHash')->with('abc')->willReturn(7);

        $analytics = $this->createMock(AnalyticsRepository::class);
        $analytics->expects(self::once())->method('recordVote')->with(7, true);

        $controller = new AnalyticsController($logs, $analytics);
        $req = (new ServerRequestFactory())
            ->createServerRequest('POST', '/analytics')
            ->withParsedBody(['log' => 'abc', 'f' => 'true']);

        $res = $controller($req, (new ResponseFactory())->createResponse());
        self::assertSame(204, $res->getStatusCode());
    }

    public function test_returns_404_when_hash_unknown(): void
    {
        $logs = $this->createMock(LogRepository::class);
        $logs->method('findByHash')->willReturn(null);
        $analytics = $this->createMock(AnalyticsRepository::class);
        $analytics->expects(self::never())->method('recordVote');

        $controller = new AnalyticsController($logs, $analytics);
        $req = (new ServerRequestFactory())
            ->createServerRequest('POST', '/analytics')
            ->withParsedBody(['log' => 'nope', 'f' => 'false']);

        $res = $controller($req, (new ResponseFactory())->createResponse());
        self::assertSame(404, $res->getStatusCode());
    }
}
