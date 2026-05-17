<?php

declare(strict_types=1);

namespace EmailConfig\Controller;

use EmailConfig\Domain\EmailAddress;
use EmailConfig\Repository\LogRepository;
use EmailConfig\Repository\TutorialRepository;
use EmailConfig\Service\DomainChecker;
use EmailConfig\Service\TutorialRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class TutorialController
{
    public function __construct(
        private readonly TutorialRepository $tutorials,
        private readonly TutorialRenderer $renderer,
        private readonly DomainChecker $domainChecker,
        private readonly LogRepository $logs,
        private readonly Environment $twig,
    ) {
    }

    public function __invoke(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $body = (array) $req->getParsedBody();
        $rawEmail = (string) ($body['email'] ?? '');
        $rawTut = (string) ($body['tutorial'] ?? '');

        if (!filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
            return $this->alert($res, 'E-mail inválido');
        }
        if ($rawTut === '') {
            return $this->alert($res, 'Favor selecionar um tutorial');
        }

        $tutorialId = (int) $rawTut;
        if (!$this->tutorials->exists($tutorialId)) {
            return $this->alert($res, 'Tutorial inexistente');
        }

        $email = EmailAddress::fromString($rawEmail);
        if (!$this->domainChecker->resolves($email->domain)) {
            return $this->alert(
                $res,
                'Ocorreu um erro de DNS. Prováveis motivos:',
                $this->dnsErrorReasons($email->domain),
                $this->dnsErrorFooter(),
            );
        }

        $tutorial = $this->tutorials->find($tutorialId);
        if ($tutorial === null) {
            return $this->alert($res, 'Tutorial inexistente');
        }

        $ip = $this->clientIp($req);
        $logId = $this->logs->record($email->address, $tutorial->id, $ip);

        $rendered = $this->renderer->render($tutorial, $email);
        $feedback = $this->twig->render('partials/tutorial_feedback.html.twig', [
            'logHash' => md5((string) $logId),
            'csrf' => [
                'nameKey' => (string) $req->getAttribute('csrf_name_key'),
                'valueKey' => (string) $req->getAttribute('csrf_value_key'),
                'name' => (string) $req->getAttribute('csrf_name'),
                'value' => (string) $req->getAttribute('csrf_value'),
            ],
        ]);

        $res->getBody()->write($rendered . $feedback);
        return $res->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * @param list<array{label: string, href: string}> $reasons
     * @param array{text: string, label: string, href: string}|null $footer
     */
    private function alert(
        ResponseInterface $res,
        string $message,
        array $reasons = [],
        ?array $footer = null,
    ): ResponseInterface {
        $html = $this->twig->render('partials/alert.html.twig', [
            'type' => 'danger',
            'message' => $message,
            'reasons' => $reasons,
            'footer' => $footer,
        ]);
        $res->getBody()->write($html);
        return $res->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    private function clientIp(ServerRequestInterface $req): string
    {
        $forwarded = $req->getHeaderLine('X-Forwarded-For');
        if ($forwarded !== '') {
            return trim(explode(',', $forwarded, 2)[0]);
        }
        return (string) ($req->getServerParams()['REMOTE_ADDR'] ?? '');
    }

    /**
     * @return list<array{label: string, href: string}>
     */
    private function dnsErrorReasons(string $domain): array
    {
        $tld = substr(strrchr($domain, '.') ?: '.', 1);
        $whois = match ($tld) {
            'br' => 'https://registro.br/cgi-bin/whois/?qr=' . urlencode($domain),
            'rio' => 'http://whois.nic.rio/',
            default => 'http://reports.internic.net/cgi/whois?whois_nic=' . urlencode($domain) . '&type=domain',
        };
        return [
            ['label' => 'Seu domínio não está registrado', 'href' => $whois],
            ['label' => 'Seu domínio está registrado, porém seus DNS não apontam para a Hostnet', 'href' => $whois],
            ['label' => 'Houve uma alteração recente de DNS, e a propagação ainda não foi feita', 'href' => 'http://www.hostnet.com.br/wiki/index.php/DNS#Propaga.C3.A7.C3.A3o_de_DNS:'],
        ];
    }

    /**
     * @return array{text: string, label: string, href: string}
     */
    private function dnsErrorFooter(): array
    {
        return [
            'text' => 'Para mais detalhes, entre em contato conosco via',
            'label' => 'HelpDesk',
            'href' => 'https://painel.hostnet.com.br/helpdesk',
        ];
    }
}
