<?php

declare(strict_types=1);

namespace EmailConfig\Config;

final class Config
{
    /** @param array<string, string> $env */
    public function __construct(
        private readonly array $env,
        private readonly ?string $appRoot = null,
    ) {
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
        $prefix = $this->requireString('DB_TABLE_PREFIX');
        if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $prefix) !== 1) {
            throw new \RuntimeException("Invalid DB_TABLE_PREFIX: {$prefix} (must match /^[A-Za-z_][A-Za-z0-9_]*$/)");
        }
        return $prefix;
    }
    public function dbDriver(): string
    {
        $driver = $this->env['DB_DRIVER'] ?? 'mysql';
        if ($driver !== 'mysql' && $driver !== 'sqlite') {
            throw new \RuntimeException("Invalid DB_DRIVER: {$driver} (must be 'mysql' or 'sqlite')");
        }
        return $driver;
    }

    public function dbPath(): string
    {
        return $this->resolvePath($this->requireString('DB_PATH'));
    }
    public function originalsPath(): string
    {
        return $this->resolvePath($this->requireString('STORAGE_IMAGES_ORIGINALS'));
    }
    public function generatedPath(): string
    {
        return $this->resolvePath($this->requireString('STORAGE_IMAGES_GENERATED'));
    }
    public function logPath(): string
    {
        return $this->resolvePath($this->requireString('LOG_PATH'));
    }
    public function twigCache(): string
    {
        return $this->resolvePath($this->requireString('TWIG_CACHE'));
    }

    /**
     * Resolve a path against the application root when relative.
     * Absolute paths (starting with "/", "\\", or "X:\") are returned as-is.
     * When no app root is configured, the raw value is returned for backward compatibility.
     */
    private function resolvePath(string $path): string
    {
        if ($this->appRoot === null || $this->isAbsolutePath($path)) {
            return $path;
        }
        return rtrim($this->appRoot, '/\\') . DIRECTORY_SEPARATOR . $path;
    }

    private function isAbsolutePath(string $path): bool
    {
        if ($path === '') {
            return false;
        }
        // Unix absolute or Windows UNC
        if ($path[0] === '/' || $path[0] === '\\') {
            return true;
        }
        // Windows drive letter, e.g. C:\foo
        return strlen($path) >= 3 && ctype_alpha($path[0]) && $path[1] === ':' && ($path[2] === '\\' || $path[2] === '/');
    }

    private function requireString(string $key): string
    {
        if (!isset($this->env[$key]) || $this->env[$key] === '') {
            throw new \RuntimeException("Missing required env var: {$key}");
        }
        return $this->env[$key];
    }
}
