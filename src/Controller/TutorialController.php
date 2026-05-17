<?php

declare(strict_types=1);

namespace EmailConfig\Controller;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Domain\EmailAddress;
use EmailConfig\Repository\LogRepository;
use EmailConfig\Service\DomainChecker;
use EmailConfig\Service\TutorialRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class TutorialController
{
    public function __construct(
        private readonly TutorialCatalog $catalog,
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
        $rawSlug = (string) ($body['tutorial'] ?? '');

        if (!filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
            return $this->alert($res, 'E-mail inválido');
        }
        if ($rawSlug === '') {
            return $this->alert($res, 'Favor selecionar um tutorial');
        }

        $tutorial = $this->catalog->findBySlug($rawSlug);
        if ($tutorial === null) {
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

        $ip = $this->clientIp($req);
        $logId = $this->logs->record($email->address, $tutorial->slug, $ip);

        $rendered = $this->renderer->render($tutorial, $email);
        $feedback = $this->twig->render('partials/tutorial_feedback.html.twig', [
            'logHash' => md5((string) $logId),
            'csrf' => [
                'name' => (string) $req->getAttribute('csrf_name'),
                'value' => (string) $req->getAttribute('csrf_value'),
            ],
        ]);

        $title = htmlspecialchars($tutorial->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $res->getBody()->write(
            '<article class="tutorial-body"><h2 class="tutorial-title">' . $title . '</h2>'
            . $rendered
            . '</article>'
            . $feedback
        );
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
            'rio' => 'https://whois.nic.rio/',
            default => 'https://reports.internic.net/cgi/whois?whois_nic=' . urlencode($domain) . '&type=domain',
        };
        return [
            ['label' => 'Seu domínio não está registrado', 'href' => $whois],
            ['label' => 'Seu domínio está registrado, porém seus DNS não apontam para a Hostnet', 'href' => $whois],
            ['label' => 'Houve uma alteração recente de DNS, e a propagação ainda não foi feita', 'href' => 'https://www.hostnet.com.br/wiki/index.php/DNS#Propaga.C3.A7.C3.A3o_de_DNS:'],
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
