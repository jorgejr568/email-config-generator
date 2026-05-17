<?php

declare(strict_types=1);

namespace EmailConfig\Config;

final class Config
{
    /** @param array<string, string> $env */
    public function __construct(private readonly array $env)
    {
    }

    public function baseUrl(): string
    {
        return $this->requireString('APP_BASE_URL');
    }
    public function debug(): bool
    {
        return $this->requireString('APP_DEBUG') === 'true';
    }
    public function dbHost(): string
    {
        return $this->requireString('DB_HOST');
    }
    public function dbPort(): int
    {
        return (int) $this->requireString('DB_PORT');
    }
    public function dbName(): string
    {
        return $this->requireString('DB_NAME');
    }
    public function dbUser(): string
    {
        return $this->requireString('DB_USER');
    }
    public function dbPass(): string
    {
        return $this->env['DB_PASS'] ?? '';
    }
    public function dbTablePrefix(): string
    {
        return $this->requireString('DB_TABLE_PREFIX');
    }
    public function originalsPath(): string
    {
        return $this->requireString('STORAGE_IMAGES_ORIGINALS');
    }
    public function generatedPath(): string
    {
        return $this->requireString('STORAGE_IMAGES_GENERATED');
    }
    public function logPath(): string
    {
        return $this->requireString('LOG_PATH');
    }
    public function twigCache(): string
    {
        return $this->requireString('TWIG_CACHE');
    }

    private function requireString(string $key): string
    {
        if (!isset($this->env[$key]) || $this->env[$key] === '') {
            throw new \RuntimeException("Missing required env var: {$key}");
        }
        return $this->env[$key];
    }
}
