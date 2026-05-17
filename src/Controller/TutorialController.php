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
            return $this->alert($res, $this->dnsErrorMessage($email->domain));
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
        ]);

        $res->getBody()->write($rendered . $feedback);
        return $res->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    private function alert(ResponseInterface $res, string $message): ResponseInterface
    {
        $html = $this->twig->render('partials/alert.html.twig', [
            'type' => 'danger',
            'message' => $message,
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

    private function dnsErrorMessage(string $domain): string
    {
        $tld = substr(strrchr($domain, '.') ?: '.', 1);
        $link = match ($tld) {
            'br' => 'https://registro.br/cgi-bin/whois/?qr=' . urlencode($domain),
            'rio' => 'http://whois.nic.rio/',
            default => 'http://reports.internic.net/cgi/whois?whois_nic=' . urlencode($domain) . '&type=domain',
        };
        $hostnetHelp = 'http://www.hostnet.com.br/wiki/index.php/DNS#Propaga.C3.A7.C3.A3o_de_DNS:';
        $hd = 'https://painel.hostnet.com.br/helpdesk';
        return 'Ocorreu um erro de DNS. Prováveis motivos:'
            . '<ol>'
            . '<li><a href="' . $link . '" target="_blank">Seu domínio não está registrado</a></li>'
            . '<li><a href="' . $link . '" target="_blank">Seu domínio está registrado, porém seus DNS não apontam para a Hostnet</a></li>'
            . '<li><a href="' . $hostnetHelp . '" target="_blank">Houve uma alteração recente de DNS, e a propagação ainda não foi feita</a></li>'
            . '</ol>'
            . 'Para mais detalhes, entre em contato conosco via <a href="' . $hd . '">HelpDesk</a>.';
    }
}
