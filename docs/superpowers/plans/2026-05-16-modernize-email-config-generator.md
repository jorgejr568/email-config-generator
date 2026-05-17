# Email Config Generator — Modernization Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rewrite the legacy 2016 PHP project into a modern, namespaced, Composer-autoloaded, test-covered application using clean architecture (Front Controller, DI Container, Repositories, Services, Twig templates) while preserving the public behaviour (generating per-user email-configuration tutorials with image overlays).

**Architecture:**
- Single front controller (`public/index.php`) bootstraps a DI container and dispatches to a Slim Framework router.
- Domain (`EmailAddress`, `Tutorial`, `TutorialGroup`) + Repositories (PDO-backed) + Services (`TutorialRenderer`, `ImageOverlayService`, `DomainChecker`, `MobileDetector`) + Controllers (`HomeController`, `TutorialController`, `AnalyticsController`).
- Twig templates replace inline PHP HTML. A single `overlay()` Twig function exposes the GD-based image-text-overlay logic.
- Config (DB credentials, paths, URLs) moves to `.env`. Hard-coded secrets are removed from source.
- SQL is parameterised via PDO prepared statements (kills SQL injection). Output is escaped through Twig autoescape (kills XSS).
- The unused FTP class, the incomplete admin stub, the dead `definitionsToTutorial.php` and the legacy `view/` + `model/` + `includes/` trees are deleted in a final cleanup step once parity is achieved.

**Tech Stack:**
- PHP 8.2+
- Composer (PSR-4 autoload under `EmailConfig\` namespace)
- Slim Framework 4 (routing + PSR-7)
- PHP-DI 7 (PSR-11 container)
- Twig 3 (templating)
- vlucas/phpdotenv 5 (env loading)
- Monolog 3 (PSR-3 logging)
- PHPUnit 10 (tests)
- PHPStan level 8 (static analysis)
- PHP-CS-Fixer (PSR-12 style)

---

## File Structure (target)

```
.
├── composer.json
├── phpunit.xml.dist
├── phpstan.neon
├── .php-cs-fixer.dist.php
├── .env.example
├── .gitignore
├── README.md                         (replaced — see Task 26)
├── public/
│   ├── index.php                     (front controller)
│   └── assets/                       (moved from view/headers + view/images/forTutorialGenerated)
├── src/
│   ├── Bootstrap/
│   │   ├── ContainerFactory.php
│   │   └── App.php
│   ├── Config/
│   │   └── Config.php
│   ├── Controller/
│   │   ├── HomeController.php
│   │   ├── TutorialController.php
│   │   └── AnalyticsController.php
│   ├── Database/
│   │   └── ConnectionFactory.php
│   ├── Domain/
│   │   ├── EmailAddress.php
│   │   ├── Tutorial.php
│   │   ├── TutorialGroup.php
│   │   └── TutorialStatus.php        (enum)
│   ├── Repository/
│   │   ├── TutorialRepository.php
│   │   ├── GroupRepository.php
│   │   ├── LogRepository.php
│   │   └── AnalyticsRepository.php
│   ├── Service/
│   │   ├── TutorialRenderer.php
│   │   ├── ImageOverlayService.php
│   │   ├── DomainChecker.php
│   │   └── MobileDetector.php
│   ├── Http/
│   │   └── JsonRequestParser.php
│   └── Twig/
│       └── OverlayExtension.php
├── templates/
│   ├── layouts/
│   │   └── base.html.twig
│   ├── home.html.twig
│   ├── partials/
│   │   ├── alert.html.twig
│   │   └── tutorial_feedback.html.twig
│   └── tutorials/
│       ├── 1.html.twig
│       ├── 2.html.twig
│       ├── ...
│       └── 22.html.twig
├── storage/
│   ├── images/originals/             (moved from view/images/tutorialImagesOriginal)
│   └── images/generated/             (replaces view/images/forTutorialGenerated)
├── var/
│   ├── cache/twig/
│   └── log/
└── tests/
    ├── Unit/
    │   ├── Domain/EmailAddressTest.php
    │   ├── Service/MobileDetectorTest.php
    │   ├── Service/ImageOverlayServiceTest.php
    │   └── Service/TutorialRendererTest.php
    └── Integration/
        ├── HomeControllerTest.php
        ├── TutorialControllerTest.php
        └── AnalyticsControllerTest.php
```

### Responsibilities

- **`Bootstrap\App`** — wires Slim app, registers routes, returns ready-to-run app instance.
- **`Bootstrap\ContainerFactory`** — builds PHP-DI container with all bindings; no service-locator usage outside this file.
- **`Config\Config`** — typed accessor over `$_ENV`; one method per config key.
- **`Database\ConnectionFactory`** — returns a PDO instance with `ERRMODE_EXCEPTION` and utf8mb4.
- **`Domain\EmailAddress`** — immutable value object; parses an email into `localPart`, `domain`, plus the derived `accountName` (`Foo Bar`), `accountUser` (`local=domain`), `contaId` (`<sld> - <email>`).
- **`Domain\Tutorial` / `TutorialGroup`** — plain data classes.
- **`Domain\TutorialStatus`** — backed enum (`OK`, `VERIFICANDO`, `EM_DESENVOLVIMENTO`, `INDISPONIVEL`).
- **`Repository\*`** — single-purpose PDO repositories; prepared statements only.
- **`Service\TutorialRenderer`** — given an `EmailAddress`, a `Tutorial`, and the originals base path, returns rendered HTML by feeding a Twig template (`templates/tutorials/{id}.html.twig`) with the right context.
- **`Service\ImageOverlayService`** — wraps GD: load PNG → draw strings → write to a tmp file → return base64 data URI. No constants, no globals.
- **`Service\DomainChecker`** — replaces `tutorial::checkDomain` (fsockopen IMAP probe); injectable for tests.
- **`Service\MobileDetector`** — replaces `design::isMobile`.
- **`Controller\HomeController`** — renders the home form with tutorial groups + selected tutorial state from query string.
- **`Controller\TutorialController`** — POST endpoint: validates email + tutorial id, runs `DomainChecker`, renders tutorial, logs.
- **`Controller\AnalyticsController`** — POST endpoint: records analytic vote.
- **`Twig\OverlayExtension`** — exposes `overlay(image, strings)` Twig function backed by `ImageOverlayService`.

---

## Pre-flight

### Task 0: Confirm baseline

**Files:**
- Read: `composer.json` (does not exist yet — confirms greenfield), `index.php`, `model/class.tutorial.php`, `model/class.conexao.php`

- [ ] **Step 1: Verify PHP version**

Run: `php -v`
Expected: PHP 8.2 or newer. If older, stop and install PHP 8.2 (the plan assumes 8.2 features such as readonly classes and `Random\Randomizer`).

- [ ] **Step 2: Verify required extensions**

Run: `php -m | grep -E 'pdo_mysql|gd|mbstring|sockets'`
Expected: all four listed. These match what the legacy code uses (mysqli replaced by PDO MySQL; GD for image overlays; sockets for `fsockopen` in `DomainChecker`; mbstring for text handling).

- [ ] **Step 3: Verify Composer is installed**

Run: `composer --version`
Expected: Composer 2.x. If missing, install from https://getcomposer.org/.

- [ ] **Step 4: Capture the legacy DB schema**

Read: `model/class.tutorial.php`, `model/class.usuario.php`
Note the tables referenced (prefix `CE_`):

- `CE_tutoriais (id_tutorial, nome, grupo, status)` — status enum-like values `OK`, `VERIFICANDO`, etc.
- `CE_grupos (id_grupo, nome)`
- `CE_log (id_log, email, tutorial, data_hora, IP)`
- `CE_analytics (id_log, funcionou)`
- `CE_users (id_usuario, ...)` — referenced but auth is dead code

Record this in a scratch note; Task 5 turns it into a SQL schema file.

---

## Phase 1 — Composer, Tooling, Container

### Task 1: Create `composer.json`

**Files:**
- Create: `composer.json`
- Create: `.gitignore`

- [ ] **Step 1: Write `composer.json`**

```json
{
    "name": "jorgejr568/email-config-generator",
    "description": "Email client configuration tutorial generator.",
    "type": "project",
    "license": "MIT",
    "require": {
        "php": ">=8.2",
        "ext-pdo": "*",
        "ext-gd": "*",
        "ext-mbstring": "*",
        "ext-sockets": "*",
        "slim/slim": "^4.13",
        "slim/psr7": "^1.6",
        "php-di/php-di": "^7.0",
        "twig/twig": "^3.8",
        "vlucas/phpdotenv": "^5.6",
        "monolog/monolog": "^3.5"
    },
    "require-dev": {
        "phpunit/phpunit": "^10.5",
        "phpstan/phpstan": "^1.10",
        "friendsofphp/php-cs-fixer": "^3.49",
        "mockery/mockery": "^1.6"
    },
    "autoload": {
        "psr-4": {
            "EmailConfig\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "EmailConfig\\Tests\\": "tests/"
        }
    },
    "scripts": {
        "test": "phpunit",
        "stan": "phpstan analyse src --level=8",
        "cs": "php-cs-fixer fix --dry-run --diff",
        "cs-fix": "php-cs-fixer fix"
    },
    "config": {
        "sort-packages": true
    }
}
```

- [ ] **Step 2: Write `.gitignore`**

```
/vendor/
/var/cache/
/var/log/
/storage/images/generated/
/.env
/.env.local
/.phpunit.result.cache
/.php-cs-fixer.cache
```

- [ ] **Step 3: Install dependencies**

Run: `composer install`
Expected: vendor/ populated, autoloader generated, exit code 0.

- [ ] **Step 4: Commit**

```bash
git add composer.json composer.lock .gitignore
git commit -m "chore: bootstrap composer project with PSR-4 autoload"
```

---

### Task 2: Configure tooling (PHPUnit, PHPStan, CS-Fixer)

**Files:**
- Create: `phpunit.xml.dist`
- Create: `phpstan.neon`
- Create: `.php-cs-fixer.dist.php`

- [ ] **Step 1: Write `phpunit.xml.dist`**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         cacheDirectory=".phpunit.cache"
         failOnRisky="true"
         failOnWarning="true">
    <testsuites>
        <testsuite name="unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="integration">
            <directory>tests/Integration</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>src</directory>
        </include>
    </source>
</phpunit>
```

- [ ] **Step 2: Write `phpstan.neon`**

```neon
parameters:
    level: 8
    paths:
        - src
    excludePaths:
        - src/Bootstrap/App.php
```

- [ ] **Step 3: Write `.php-cs-fixer.dist.php`**

```php
<?php
declare(strict_types=1);

$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__ . '/src', __DIR__ . '/tests'])
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
        '@PHP82Migration' => true,
        'declare_strict_types' => true,
        'array_syntax' => ['syntax' => 'short'],
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'no_unused_imports' => true,
    ])
    ->setFinder($finder);
```

- [ ] **Step 4: Run tooling smoke checks**

Run: `vendor/bin/phpunit --version && vendor/bin/phpstan --version && vendor/bin/php-cs-fixer --version`
Expected: all three print versions, exit code 0.

- [ ] **Step 5: Commit**

```bash
git add phpunit.xml.dist phpstan.neon .php-cs-fixer.dist.php
git commit -m "chore: add phpunit, phpstan, and cs-fixer config"
```

---

### Task 3: Add `.env.example` and `Config` class

**Files:**
- Create: `.env.example`
- Create: `src/Config/Config.php`
- Test: `tests/Unit/Config/ConfigTest.php`

- [ ] **Step 1: Write `.env.example`**

```
APP_ENV=dev
APP_DEBUG=true
APP_BASE_URL=http://localhost:8000

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=email_config
DB_USER=root
DB_PASS=
DB_TABLE_PREFIX=CE_

# Path where original tutorial images are stored.
STORAGE_IMAGES_ORIGINALS=storage/images/originals
# Path where temporary GD-generated images are written.
STORAGE_IMAGES_GENERATED=storage/images/generated

LOG_PATH=var/log/app.log
TWIG_CACHE=var/cache/twig
```

- [ ] **Step 2: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Config;

use EmailConfig\Config\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function test_returns_typed_values_from_env_array(): void
    {
        $config = new Config([
            'APP_BASE_URL' => 'http://example.test/',
            'APP_DEBUG' => 'true',
            'DB_HOST' => 'db',
            'DB_PORT' => '3307',
            'DB_NAME' => 'foo',
            'DB_USER' => 'u',
            'DB_PASS' => 'p',
            'DB_TABLE_PREFIX' => 'X_',
            'STORAGE_IMAGES_ORIGINALS' => '/o',
            'STORAGE_IMAGES_GENERATED' => '/g',
            'LOG_PATH' => '/var/log/x.log',
            'TWIG_CACHE' => '/cache',
        ]);

        self::assertSame('http://example.test/', $config->baseUrl());
        self::assertTrue($config->debug());
        self::assertSame('db', $config->dbHost());
        self::assertSame(3307, $config->dbPort());
        self::assertSame('X_', $config->dbTablePrefix());
        self::assertSame('/o', $config->originalsPath());
        self::assertSame('/g', $config->generatedPath());
    }

    public function test_throws_for_missing_required_key(): void
    {
        $this->expectException(\RuntimeException::class);
        new Config([])->baseUrl();
    }
}
```

- [ ] **Step 3: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Config/ConfigTest.php`
Expected: FAIL with `Class "EmailConfig\Config\Config" not found`.

- [ ] **Step 4: Implement `Config`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Config;

final class Config
{
    /** @param array<string, string> $env */
    public function __construct(private readonly array $env) {}

    public function baseUrl(): string         { return $this->requireString('APP_BASE_URL'); }
    public function debug(): bool             { return $this->requireString('APP_DEBUG') === 'true'; }
    public function dbHost(): string          { return $this->requireString('DB_HOST'); }
    public function dbPort(): int             { return (int) $this->requireString('DB_PORT'); }
    public function dbName(): string          { return $this->requireString('DB_NAME'); }
    public function dbUser(): string          { return $this->requireString('DB_USER'); }
    public function dbPass(): string          { return $this->env['DB_PASS'] ?? ''; }
    public function dbTablePrefix(): string   { return $this->requireString('DB_TABLE_PREFIX'); }
    public function originalsPath(): string   { return $this->requireString('STORAGE_IMAGES_ORIGINALS'); }
    public function generatedPath(): string   { return $this->requireString('STORAGE_IMAGES_GENERATED'); }
    public function logPath(): string         { return $this->requireString('LOG_PATH'); }
    public function twigCache(): string       { return $this->requireString('TWIG_CACHE'); }

    private function requireString(string $key): string
    {
        if (!isset($this->env[$key]) || $this->env[$key] === '') {
            throw new \RuntimeException("Missing required env var: {$key}");
        }
        return $this->env[$key];
    }
}
```

- [ ] **Step 5: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Config/ConfigTest.php`
Expected: PASS (2 tests).

- [ ] **Step 6: Commit**

```bash
git add .env.example src/Config tests/Unit/Config
git commit -m "feat(config): typed env-backed Config accessor"
```

---

### Task 4: Container factory

**Files:**
- Create: `src/Bootstrap/ContainerFactory.php`
- Test: `tests/Unit/Bootstrap/ContainerFactoryTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Bootstrap;

use EmailConfig\Bootstrap\ContainerFactory;
use EmailConfig\Config\Config;
use PHPUnit\Framework\TestCase;
use Twig\Environment;

final class ContainerFactoryTest extends TestCase
{
    public function test_builds_container_with_core_bindings(): void
    {
        $container = ContainerFactory::create(self::envArray());

        self::assertInstanceOf(Config::class, $container->get(Config::class));
        self::assertInstanceOf(Environment::class, $container->get(Environment::class));
    }

    /** @return array<string, string> */
    private static function envArray(): array
    {
        return [
            'APP_BASE_URL' => 'http://localhost/',
            'APP_DEBUG' => 'true',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_NAME' => 'x',
            'DB_USER' => 'x',
            'DB_PASS' => '',
            'DB_TABLE_PREFIX' => 'CE_',
            'STORAGE_IMAGES_ORIGINALS' => sys_get_temp_dir(),
            'STORAGE_IMAGES_GENERATED' => sys_get_temp_dir(),
            'LOG_PATH' => sys_get_temp_dir() . '/app.log',
            'TWIG_CACHE' => sys_get_temp_dir() . '/twig',
        ];
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Bootstrap/ContainerFactoryTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `ContainerFactory`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Bootstrap;

use DI\Container;
use DI\ContainerBuilder;
use EmailConfig\Config\Config;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use PDO;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class ContainerFactory
{
    /** @param array<string, string> $env */
    public static function create(array $env): Container
    {
        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);
        $builder->addDefinitions([
            Config::class => static fn () => new Config($env),
            PDO::class => static function (Config $c): PDO {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $c->dbHost(), $c->dbPort(), $c->dbName()
                );
                return new PDO($dsn, $c->dbUser(), $c->dbPass(), [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            },
            Environment::class => static function (Config $c): Environment {
                $loader = new FilesystemLoader(__DIR__ . '/../../templates');
                return new Environment($loader, [
                    'cache' => $c->debug() ? false : $c->twigCache(),
                    'autoescape' => 'html',
                    'strict_variables' => true,
                ]);
            },
            LoggerInterface::class => static function (Config $c): LoggerInterface {
                $log = new Logger('app');
                $log->pushHandler(new StreamHandler($c->logPath(), Logger::DEBUG));
                return $log;
            },
        ]);
        return $builder->build();
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Bootstrap/ContainerFactoryTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Bootstrap tests/Unit/Bootstrap
git commit -m "feat(bootstrap): PHP-DI container factory with core bindings"
```

---

## Phase 2 — Domain, Database, Repositories

### Task 5: SQL schema file

**Files:**
- Create: `database/schema.sql`

- [ ] **Step 1: Write the schema**

```sql
-- Tables for the email config tutorial generator.
-- Prefix is configurable via DB_TABLE_PREFIX; this file uses CE_ as the legacy default.

CREATE TABLE IF NOT EXISTS `CE_grupos` (
    `id_grupo` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `CE_tutoriais` (
    `id_tutorial` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(160) NOT NULL,
    `grupo` INT UNSIGNED NOT NULL,
    `status` ENUM('OK','VERIFICANDO','EM_DESENVOLVIMENTO','INDISPONIVEL') NOT NULL DEFAULT 'EM_DESENVOLVIMENTO',
    CONSTRAINT `fk_tut_grupo` FOREIGN KEY (`grupo`) REFERENCES `CE_grupos`(`id_grupo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `CE_log` (
    `id_log` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `tutorial` INT UNSIGNED NOT NULL,
    `data_hora` DATETIME NOT NULL,
    `IP` VARCHAR(64) NOT NULL,
    INDEX `idx_log_tutorial` (`tutorial`),
    CONSTRAINT `fk_log_tutorial` FOREIGN KEY (`tutorial`) REFERENCES `CE_tutoriais`(`id_tutorial`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `CE_analytics` (
    `id_analytic` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `id_log` INT UNSIGNED NOT NULL,
    `funcionou` TINYINT(1) NOT NULL,
    INDEX `idx_an_log` (`id_log`),
    CONSTRAINT `fk_an_log` FOREIGN KEY (`id_log`) REFERENCES `CE_log`(`id_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

- [ ] **Step 2: Commit**

```bash
git add database/schema.sql
git commit -m "feat(db): canonical schema for tutoriais/grupos/log/analytics"
```

---

### Task 6: `EmailAddress` value object

**Files:**
- Create: `src/Domain/EmailAddress.php`
- Test: `tests/Unit/Domain/EmailAddressTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Domain;

use EmailConfig\Domain\EmailAddress;
use PHPUnit\Framework\TestCase;

final class EmailAddressTest extends TestCase
{
    public function test_parses_email_into_components(): void
    {
        $e = EmailAddress::fromString('jorge.junior@example.com.br');

        self::assertSame('jorge.junior@example.com.br', $e->address);
        self::assertSame('jorge.junior', $e->localPart);
        self::assertSame('example.com.br', $e->domain);
        self::assertSame('Jorge Junior', $e->accountName);
        self::assertSame('jorge.junior=example.com.br', $e->accountUser);
        self::assertSame('example - jorge.junior@example.com.br', $e->contaId);
    }

    public function test_trims_and_lowercases_input(): void
    {
        $e = EmailAddress::fromString('  Foo_Bar@Example.COM ');
        self::assertSame('foo_bar@example.com', $e->address);
        self::assertSame('Foo Bar', $e->accountName);
    }

    public function test_rejects_invalid_email(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        EmailAddress::fromString('not-an-email');
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Domain/EmailAddressTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `EmailAddress`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class EmailAddress
{
    private function __construct(
        public string $address,
        public string $localPart,
        public string $domain,
        public string $accountName,
        public string $accountUser,
        public string $contaId,
    ) {}

    public static function fromString(string $raw): self
    {
        $normalised = strtolower(trim($raw));
        if (!filter_var($normalised, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("Invalid email: {$raw}");
        }
        [$local, $domain] = explode('@', $normalised, 2);
        $accountName = ucwords(str_replace(['_', '.', '-'], ' ', $local));
        $accountUser = "{$local}={$domain}";
        $sld = strtok($domain, '.') ?: $domain;
        $contaId = "{$sld} - {$normalised}";

        return new self($normalised, $local, $domain, $accountName, $accountUser, $contaId);
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Domain/EmailAddressTest.php`
Expected: PASS (3 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Domain/EmailAddress.php tests/Unit/Domain
git commit -m "feat(domain): EmailAddress value object with parsing"
```

---

### Task 7: `Tutorial`, `TutorialGroup`, `TutorialStatus`

**Files:**
- Create: `src/Domain/TutorialStatus.php`
- Create: `src/Domain/Tutorial.php`
- Create: `src/Domain/TutorialGroup.php`
- Test: `tests/Unit/Domain/TutorialTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Domain;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;
use EmailConfig\Domain\TutorialStatus;
use PHPUnit\Framework\TestCase;

final class TutorialTest extends TestCase
{
    public function test_tutorial_is_published_when_status_is_ok_or_verificando(): void
    {
        $t1 = new Tutorial(1, 'iPhone', 3, TutorialStatus::OK);
        $t2 = new Tutorial(2, 'Android', 3, TutorialStatus::VERIFICANDO);
        $t3 = new Tutorial(3, 'BB', 3, TutorialStatus::EM_DESENVOLVIMENTO);

        self::assertTrue($t1->isPublished());
        self::assertTrue($t2->isPublished());
        self::assertFalse($t3->isPublished());
    }

    public function test_group_holds_id_and_name(): void
    {
        $g = new TutorialGroup(5, 'Mobile');
        self::assertSame(5, $g->id);
        self::assertSame('Mobile', $g->name);
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Domain/TutorialTest.php`
Expected: FAIL — classes not found.

- [ ] **Step 3: Implement enum**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Domain;

enum TutorialStatus: string
{
    case OK = 'OK';
    case VERIFICANDO = 'VERIFICANDO';
    case EM_DESENVOLVIMENTO = 'EM_DESENVOLVIMENTO';
    case INDISPONIVEL = 'INDISPONIVEL';

    public function isPublished(): bool
    {
        return $this === self::OK || $this === self::VERIFICANDO;
    }
}
```

- [ ] **Step 4: Implement `Tutorial`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class Tutorial
{
    public function __construct(
        public int $id,
        public string $name,
        public int $groupId,
        public TutorialStatus $status,
    ) {}

    public function isPublished(): bool
    {
        return $this->status->isPublished();
    }
}
```

- [ ] **Step 5: Implement `TutorialGroup`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class TutorialGroup
{
    public function __construct(public int $id, public string $name) {}
}
```

- [ ] **Step 6: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Domain/TutorialTest.php`
Expected: PASS (2 tests).

- [ ] **Step 7: Commit**

```bash
git add src/Domain tests/Unit/Domain
git commit -m "feat(domain): Tutorial, TutorialGroup, TutorialStatus enum"
```

---

### Task 8: `TutorialRepository`

**Files:**
- Create: `src/Repository/TutorialRepository.php`
- Test: `tests/Unit/Repository/TutorialRepositoryTest.php`

The legacy `tutorial::tutorialExiste`, `getTutorialData`, `getPublishedTutoriais`, `getTutoriaisFromOneGroup` move here.

- [ ] **Step 1: Write the failing test (uses in-memory SQLite)**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Repository;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Repository\TutorialRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class TutorialRepositoryTest extends TestCase
{
    private PDO $pdo;
    private TutorialRepository $repo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE CE_grupos (id_grupo INTEGER PRIMARY KEY, nome TEXT)');
        $this->pdo->exec('CREATE TABLE CE_tutoriais (id_tutorial INTEGER PRIMARY KEY, nome TEXT, grupo INTEGER, status TEXT)');
        $this->pdo->exec("INSERT INTO CE_grupos VALUES (1,'Mobile'),(2,'Desktop')");
        $this->pdo->exec("INSERT INTO CE_tutoriais VALUES
            (1,'iPhone',1,'OK'),
            (2,'Android Gmail',1,'VERIFICANDO'),
            (3,'BlackBerry',1,'EM_DESENVOLVIMENTO'),
            (4,'Outlook',2,'OK')");
        $this->repo = new TutorialRepository($this->pdo, 'CE_');
    }

    public function test_exists_returns_true_for_known_id(): void
    {
        self::assertTrue($this->repo->exists(1));
        self::assertFalse($this->repo->exists(999));
    }

    public function test_find_returns_tutorial(): void
    {
        $t = $this->repo->find(1);
        self::assertInstanceOf(Tutorial::class, $t);
        self::assertSame('iPhone', $t->name);
        self::assertSame(TutorialStatus::OK, $t->status);
    }

    public function test_find_returns_null_when_missing(): void
    {
        self::assertNull($this->repo->find(999));
    }

    public function test_published_excludes_em_desenvolvimento(): void
    {
        $list = $this->repo->published();
        self::assertCount(3, $list);
        self::assertNotContains(3, array_map(static fn (Tutorial $t) => $t->id, $list));
    }

    public function test_published_in_group_filters_by_group(): void
    {
        $list = $this->repo->publishedInGroup(1);
        self::assertCount(2, $list);
        self::assertSame([1, 2], array_map(static fn (Tutorial $t) => $t->id, $list));
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Repository/TutorialRepositoryTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `TutorialRepository`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Repository;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use PDO;

final class TutorialRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {}

    public function exists(int $id): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM {$this->prefix}tutoriais WHERE id_tutorial = :id");
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function find(int $id): ?Tutorial
    {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->prefix}tutoriais WHERE id_tutorial = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    /** @return list<Tutorial> */
    public function published(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM {$this->prefix}tutoriais WHERE status IN ('OK','VERIFICANDO') ORDER BY grupo, id_tutorial"
        );
        return array_map($this->hydrate(...), $stmt->fetchAll());
    }

    /** @return list<Tutorial> */
    public function publishedInGroup(int $groupId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->prefix}tutoriais WHERE status IN ('OK','VERIFICANDO') AND grupo = :g ORDER BY id_tutorial"
        );
        $stmt->execute(['g' => $groupId]);
        return array_map($this->hydrate(...), $stmt->fetchAll());
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Tutorial
    {
        return new Tutorial(
            (int) $row['id_tutorial'],
            (string) $row['nome'],
            (int) $row['grupo'],
            TutorialStatus::from((string) $row['status']),
        );
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Repository/TutorialRepositoryTest.php`
Expected: PASS (5 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Repository/TutorialRepository.php tests/Unit/Repository/TutorialRepositoryTest.php
git commit -m "feat(repo): TutorialRepository with prepared statements"
```

---

### Task 9: `GroupRepository`

**Files:**
- Create: `src/Repository/GroupRepository.php`
- Test: `tests/Unit/Repository/GroupRepositoryTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Repository;

use EmailConfig\Domain\TutorialGroup;
use EmailConfig\Repository\GroupRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class GroupRepositoryTest extends TestCase
{
    public function test_all_returns_groups_ordered_by_id(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE CE_grupos (id_grupo INTEGER PRIMARY KEY, nome TEXT)');
        $pdo->exec("INSERT INTO CE_grupos VALUES (2,'Desktop'),(1,'Mobile')");

        $repo = new GroupRepository($pdo, 'CE_');
        $groups = $repo->all();

        self::assertCount(2, $groups);
        self::assertInstanceOf(TutorialGroup::class, $groups[0]);
        self::assertSame(1, $groups[0]->id);
        self::assertSame('Mobile', $groups[0]->name);
        self::assertSame(2, $groups[1]->id);
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Repository/GroupRepositoryTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `GroupRepository`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Repository;

use EmailConfig\Domain\TutorialGroup;
use PDO;

final class GroupRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {}

    /** @return list<TutorialGroup> */
    public function all(): array
    {
        $stmt = $this->pdo->query("SELECT id_grupo, nome FROM {$this->prefix}grupos ORDER BY id_grupo");
        return array_map(
            static fn (array $r) => new TutorialGroup((int) $r['id_grupo'], (string) $r['nome']),
            $stmt->fetchAll(),
        );
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Repository/GroupRepositoryTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Repository/GroupRepository.php tests/Unit/Repository/GroupRepositoryTest.php
git commit -m "feat(repo): GroupRepository"
```

---

### Task 10: `LogRepository` and `AnalyticsRepository`

**Files:**
- Create: `src/Repository/LogRepository.php`
- Create: `src/Repository/AnalyticsRepository.php`
- Test: `tests/Unit/Repository/LogRepositoryTest.php`
- Test: `tests/Unit/Repository/AnalyticsRepositoryTest.php`

- [ ] **Step 1: Write the failing test for `LogRepository`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Repository;

use EmailConfig\Repository\LogRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class LogRepositoryTest extends TestCase
{
    public function test_record_inserts_row_and_returns_id(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE CE_log (id_log INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, tutorial INTEGER, data_hora TEXT, IP TEXT)');

        $repo = new LogRepository($pdo, 'CE_');
        $id = $repo->record('foo@bar.com', 4, '10.0.0.1');

        self::assertSame(1, $id);
        $row = $pdo->query('SELECT * FROM CE_log')->fetch();
        self::assertSame('foo@bar.com', $row['email']);
        self::assertSame(4, (int) $row['tutorial']);
        self::assertSame('10.0.0.1', $row['IP']);
    }

    public function test_find_id_by_md5_hash(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE CE_log (id_log INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, tutorial INTEGER, data_hora TEXT, IP TEXT)');
        $pdo->exec("INSERT INTO CE_log VALUES (7,'x@y.z',1,'2026-01-01 00:00:00','1.1.1.1')");

        $repo = new LogRepository($pdo, 'CE_');
        self::assertSame(7, $repo->findByHash(md5('7')));
        self::assertNull($repo->findByHash('does-not-exist'));
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Repository/LogRepositoryTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `LogRepository`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Repository;

use PDO;

final class LogRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {}

    public function record(string $email, int $tutorialId, string $ip): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO {$this->prefix}log (email, tutorial, data_hora, IP)
             VALUES (:email, :tutorial, :ts, :ip)"
        );
        $stmt->execute([
            'email' => $email,
            'tutorial' => $tutorialId,
            'ts' => date('Y-m-d H:i:s'),
            'ip' => $ip,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findByHash(string $md5Hash): ?int
    {
        $stmt = $this->pdo->prepare("SELECT id_log FROM {$this->prefix}log WHERE md5(id_log) = :h LIMIT 1");
        // sqlite has no md5(); fall back to PHP-side comparison only if driver lacks it.
        try {
            $stmt->execute(['h' => $md5Hash]);
            $id = $stmt->fetchColumn();
            return $id === false ? null : (int) $id;
        } catch (\PDOException) {
            $all = $this->pdo->query("SELECT id_log FROM {$this->prefix}log")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($all as $candidate) {
                if (md5((string) $candidate) === $md5Hash) {
                    return (int) $candidate;
                }
            }
            return null;
        }
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Repository/LogRepositoryTest.php`
Expected: PASS (2 tests).

- [ ] **Step 5: Write the failing test for `AnalyticsRepository`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Repository;

use EmailConfig\Repository\AnalyticsRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class AnalyticsRepositoryTest extends TestCase
{
    public function test_record_vote_inserts_row(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE CE_analytics (id_analytic INTEGER PRIMARY KEY AUTOINCREMENT, id_log INTEGER, funcionou INTEGER)');

        $repo = new AnalyticsRepository($pdo, 'CE_');
        $repo->recordVote(7, true);
        $repo->recordVote(8, false);

        $rows = $pdo->query('SELECT id_log, funcionou FROM CE_analytics ORDER BY id_log')->fetchAll();
        self::assertSame([['id_log' => 7, 'funcionou' => 1], ['id_log' => 8, 'funcionou' => 0]], $rows);
    }
}
```

- [ ] **Step 6: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Repository/AnalyticsRepositoryTest.php`
Expected: FAIL — class not found.

- [ ] **Step 7: Implement `AnalyticsRepository`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Repository;

use PDO;

final class AnalyticsRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,
    ) {}

    public function recordVote(int $logId, bool $worked): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO {$this->prefix}analytics (id_log, funcionou) VALUES (:id, :f)"
        );
        $stmt->execute(['id' => $logId, 'f' => $worked ? 1 : 0]);
    }
}
```

- [ ] **Step 8: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Repository/AnalyticsRepositoryTest.php`
Expected: PASS.

- [ ] **Step 9: Bind repositories in container**

Open `src/Bootstrap/ContainerFactory.php` and add to the definitions array (after the existing entries):

```php
            \EmailConfig\Repository\TutorialRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\TutorialRepository($p, $c->dbTablePrefix()),
            \EmailConfig\Repository\GroupRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\GroupRepository($p, $c->dbTablePrefix()),
            \EmailConfig\Repository\LogRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\LogRepository($p, $c->dbTablePrefix()),
            \EmailConfig\Repository\AnalyticsRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\AnalyticsRepository($p, $c->dbTablePrefix()),
```

- [ ] **Step 10: Commit**

```bash
git add src/Repository src/Bootstrap/ContainerFactory.php tests/Unit/Repository
git commit -m "feat(repo): LogRepository, AnalyticsRepository, container wiring"
```

---

## Phase 3 — Services

### Task 11: `MobileDetector` service

**Files:**
- Create: `src/Service/MobileDetector.php`
- Test: `tests/Unit/Service/MobileDetectorTest.php`

The legacy `design::isMobile()` regex moves into this service so it can be unit-tested without a global `$_SERVER`.

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Service\MobileDetector;
use PHPUnit\Framework\TestCase;

final class MobileDetectorTest extends TestCase
{
    public function test_detects_iphone(): void
    {
        $det = new MobileDetector();
        self::assertTrue($det->isMobile('Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) Mobile/15E148'));
    }

    public function test_detects_android(): void
    {
        $det = new MobileDetector();
        self::assertTrue($det->isMobile('Mozilla/5.0 (Linux; Android 11; Pixel 5) Mobile Safari'));
    }

    public function test_rejects_desktop(): void
    {
        $det = new MobileDetector();
        self::assertFalse($det->isMobile('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari'));
    }

    public function test_empty_user_agent_is_not_mobile(): void
    {
        $det = new MobileDetector();
        self::assertFalse($det->isMobile(''));
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Service/MobileDetectorTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `MobileDetector`**

Port the regex pair from `model/class.design.php:47-49` verbatim into a method that accepts the UA string. Keep both regexes — the second-token four-char check catches devices that the first regex misses.

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Service;

final class MobileDetector
{
    private const PRIMARY = '/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows (ce|phone)|xda|xiino/i';
    private const PREFIX  = '/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i';

    public function isMobile(string $userAgent): bool
    {
        if ($userAgent === '') {
            return false;
        }
        return (bool) preg_match(self::PRIMARY, $userAgent)
            || (bool) preg_match(self::PREFIX, substr($userAgent, 0, 4));
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Service/MobileDetectorTest.php`
Expected: PASS (4 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Service/MobileDetector.php tests/Unit/Service/MobileDetectorTest.php
git commit -m "feat(service): MobileDetector ported from legacy design class"
```

---

### Task 12: `DomainChecker` service

**Files:**
- Create: `src/Service/DomainChecker.php`
- Test: `tests/Unit/Service/DomainCheckerTest.php`

The legacy `tutorial::checkDomain` does `fsockopen("mbox.$domain", 143)`. We inject a socket-opener closure so tests don't actually open TCP connections.

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Service\DomainChecker;
use PHPUnit\Framework\TestCase;

final class DomainCheckerTest extends TestCase
{
    public function test_returns_true_when_socket_opens(): void
    {
        $opener = static fn (string $host, int $port, float $timeout): mixed => fopen('php://memory', 'r');
        $checker = new DomainChecker($opener);
        self::assertTrue($checker->resolves('example.com'));
    }

    public function test_returns_false_when_socket_fails(): void
    {
        $opener = static fn (string $host, int $port, float $timeout): mixed => false;
        $checker = new DomainChecker($opener);
        self::assertFalse($checker->resolves('example.com'));
    }

    public function test_passes_mbox_subdomain_and_imap_port(): void
    {
        $seen = [];
        $opener = static function (string $host, int $port, float $timeout) use (&$seen): mixed {
            $seen = [$host, $port, $timeout];
            return fopen('php://memory', 'r');
        };
        (new DomainChecker($opener))->resolves('example.com');
        self::assertSame(['mbox.example.com', 143, 1.0], $seen);
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Service/DomainCheckerTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `DomainChecker`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Service;

final class DomainChecker
{
    /** @var \Closure(string, int, float): mixed */
    private \Closure $opener;

    public function __construct(?callable $opener = null)
    {
        $this->opener = $opener !== null
            ? \Closure::fromCallable($opener)
            : static fn (string $h, int $p, float $t): mixed => @fsockopen($h, $p, $errno, $errstr, $t);
    }

    public function resolves(string $domain): bool
    {
        $fp = ($this->opener)("mbox.{$domain}", 143, 1.0);
        if (\is_resource($fp)) {
            fclose($fp);
            return true;
        }
        return false;
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Service/DomainCheckerTest.php`
Expected: PASS (3 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Service/DomainChecker.php tests/Unit/Service/DomainCheckerTest.php
git commit -m "feat(service): DomainChecker with injectable socket opener"
```

---

### Task 13: `ImageOverlayService`

**Files:**
- Create: `src/Service/ImageOverlayService.php`
- Test: `tests/Unit/Service/ImageOverlayServiceTest.php`

Encapsulates the GD pattern repeated across all tutorial files: load PNG → draw N strings → emit base64 data URI.

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Service\ImageOverlayService;
use PHPUnit\Framework\TestCase;

final class ImageOverlayServiceTest extends TestCase
{
    private string $tmpDir;
    private string $originalsDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/eco-overlay-' . uniqid();
        $this->originalsDir = $this->tmpDir . '/originals';
        mkdir($this->originalsDir, 0777, true);

        $img = imagecreatetruecolor(100, 50);
        imagefilledrectangle($img, 0, 0, 100, 50, imagecolorallocate($img, 255, 255, 255));
        imagepng($img, $this->originalsDir . '/Img1.png');
        imagedestroy($img);
    }

    protected function tearDown(): void
    {
        @unlink($this->originalsDir . '/Img1.png');
        @rmdir($this->originalsDir);
        @rmdir($this->tmpDir);
    }

    public function test_returns_base64_data_uri(): void
    {
        $svc = new ImageOverlayService($this->originalsDir, $this->tmpDir);
        $uri = $svc->render('Img1.png', [
            ['text' => 'hello', 'x' => 5, 'y' => 5],
        ]);

        self::assertStringStartsWith('data:image/png;base64,', $uri);
        $decoded = base64_decode(substr($uri, strlen('data:image/png;base64,')), true);
        self::assertNotFalse($decoded);
        self::assertNotEmpty($decoded);
        self::assertSame("\x89PNG", substr($decoded, 0, 4));
    }

    public function test_missing_original_throws(): void
    {
        $svc = new ImageOverlayService($this->originalsDir, $this->tmpDir);
        $this->expectException(\RuntimeException::class);
        $svc->render('nope.png', []);
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Service/ImageOverlayServiceTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `ImageOverlayService`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Service;

final class ImageOverlayService
{
    public function __construct(
        private readonly string $originalsDir,
        private readonly string $generatedDir,
    ) {}

    /**
     * @param list<array{text: string, x: int, y: int, font?: int, color?: array{0:int,1:int,2:int}}> $strings
     */
    public function render(string $originalRelativePath, array $strings): string
    {
        $src = rtrim($this->originalsDir, '/') . '/' . ltrim($originalRelativePath, '/');
        if (!is_file($src)) {
            throw new \RuntimeException("Original image not found: {$src}");
        }
        $img = imagecreatefrompng($src);
        if ($img === false) {
            throw new \RuntimeException("Failed to load PNG: {$src}");
        }
        foreach ($strings as $s) {
            $font = $s['font'] ?? 2;
            $color = $s['color'] ?? [0, 0, 0];
            $allocated = imagecolorallocate($img, $color[0], $color[1], $color[2]);
            imagestring($img, $font, $s['x'], $s['y'], $s['text'], $allocated);
        }

        if (!is_dir($this->generatedDir)) {
            mkdir($this->generatedDir, 0775, true);
        }
        $tmp = $this->generatedDir . '/tmp-' . bin2hex(random_bytes(8)) . '.png';
        imagepng($img, $tmp);
        imagedestroy($img);

        $data = file_get_contents($tmp);
        unlink($tmp);

        return 'data:image/png;base64,' . base64_encode((string) $data);
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Service/ImageOverlayServiceTest.php`
Expected: PASS (2 tests).

- [ ] **Step 5: Bind in container**

Open `src/Bootstrap/ContainerFactory.php` and add to definitions:

```php
            \EmailConfig\Service\ImageOverlayService::class => static fn (Config $c) =>
                new \EmailConfig\Service\ImageOverlayService($c->originalsPath(), $c->generatedPath()),
            \EmailConfig\Service\DomainChecker::class => static fn () =>
                new \EmailConfig\Service\DomainChecker(),
            \EmailConfig\Service\MobileDetector::class => static fn () =>
                new \EmailConfig\Service\MobileDetector(),
```

- [ ] **Step 6: Commit**

```bash
git add src/Service src/Bootstrap/ContainerFactory.php tests/Unit/Service
git commit -m "feat(service): ImageOverlayService with GD-backed PNG overlay"
```

---

### Task 14: Twig `OverlayExtension`

**Files:**
- Create: `src/Twig/OverlayExtension.php`
- Test: `tests/Unit/Twig/OverlayExtensionTest.php`

Exposes `overlay(image, [{text,x,y,...}, ...])` and `static_image(relPath)` Twig functions so templates never touch GD directly.

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Twig;

use EmailConfig\Service\ImageOverlayService;
use EmailConfig\Twig\OverlayExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class OverlayExtensionTest extends TestCase
{
    public function test_overlay_function_calls_service_and_returns_uri(): void
    {
        $service = $this->createMock(ImageOverlayService::class);
        $service->expects(self::once())
            ->method('render')
            ->with('Img1.png', [['text' => 'foo', 'x' => 1, 'y' => 2]])
            ->willReturn('data:image/png;base64,XYZ');

        $twig = new Environment(new ArrayLoader([
            'view' => '{{ overlay("Img1.png", [{text: "foo", x: 1, y: 2}]) }}',
        ]));
        $twig->addExtension(new OverlayExtension($service, 'http://localhost/assets/originals/'));

        self::assertSame('data:image/png;base64,XYZ', $twig->render('view'));
    }

    public function test_static_image_returns_public_url(): void
    {
        $service = $this->createMock(ImageOverlayService::class);
        $twig = new Environment(new ArrayLoader([
            'view' => '{{ static_image("3/img1.png") }}',
        ]));
        $twig->addExtension(new OverlayExtension($service, 'http://localhost/assets/originals/'));

        self::assertSame('http://localhost/assets/originals/3/img1.png', $twig->render('view'));
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Twig/OverlayExtensionTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `OverlayExtension`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Twig;

use EmailConfig\Service\ImageOverlayService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class OverlayExtension extends AbstractExtension
{
    public function __construct(
        private readonly ImageOverlayService $service,
        private readonly string $publicOriginalsUrl,
    ) {}

    /** @return list<TwigFunction> */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('overlay', fn (string $img, array $strings): string =>
                $this->service->render($img, $strings),
            ),
            new TwigFunction('static_image', fn (string $rel): string =>
                rtrim($this->publicOriginalsUrl, '/') . '/' . ltrim($rel, '/'),
            ),
        ];
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Twig/OverlayExtensionTest.php`
Expected: PASS (2 tests).

- [ ] **Step 5: Register extension in container**

In `src/Bootstrap/ContainerFactory.php`, expand the `Environment::class` definition to add the extension after construction:

```php
            Environment::class => static function (Config $c, \EmailConfig\Service\ImageOverlayService $svc): Environment {
                $loader = new FilesystemLoader(__DIR__ . '/../../templates');
                $twig = new Environment($loader, [
                    'cache' => $c->debug() ? false : $c->twigCache(),
                    'autoescape' => 'html',
                    'strict_variables' => true,
                ]);
                $twig->addExtension(new \EmailConfig\Twig\OverlayExtension(
                    $svc,
                    rtrim($c->baseUrl(), '/') . '/assets/originals/',
                ));
                return $twig;
            },
```

- [ ] **Step 6: Commit**

```bash
git add src/Twig src/Bootstrap/ContainerFactory.php tests/Unit/Twig
git commit -m "feat(twig): OverlayExtension exposing overlay() and static_image()"
```

---

### Task 15: `TutorialRenderer` service

**Files:**
- Create: `src/Service/TutorialRenderer.php`
- Test: `tests/Unit/Service/TutorialRendererTest.php`

`TutorialRenderer` takes an `EmailAddress` + `Tutorial`, loads `templates/tutorials/{id}.html.twig`, and renders it with the standard variable set (`email`, `domain`, `accountName`, `accountUser`, `contaId`, `tutorial`, `tutorialDir`).

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Domain\EmailAddress;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Service\TutorialRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TutorialRendererTest extends TestCase
{
    public function test_renders_with_email_context(): void
    {
        $twig = new Environment(new ArrayLoader([
            'tutorials/4.html.twig' => 'name={{ accountName }} email={{ email }} user={{ accountUser }} tut={{ tutorial.name }} dir={{ tutorialDir }}',
        ]));
        $renderer = new TutorialRenderer($twig);

        $html = $renderer->render(
            new Tutorial(4, 'iPhone', 1, TutorialStatus::OK),
            EmailAddress::fromString('jorge.junior@example.com'),
        );

        self::assertSame(
            'name=Jorge Junior email=jorge.junior@example.com user=jorge.junior=example.com tut=iPhone dir=4',
            $html,
        );
    }

    public function test_missing_template_throws(): void
    {
        $twig = new Environment(new ArrayLoader([]));
        $renderer = new TutorialRenderer($twig);
        $this->expectException(\RuntimeException::class);
        $renderer->render(
            new Tutorial(999, 'nope', 1, TutorialStatus::OK),
            EmailAddress::fromString('a@b.com'),
        );
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `TutorialRenderer`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Service;

use EmailConfig\Domain\EmailAddress;
use EmailConfig\Domain\Tutorial;
use Twig\Environment;
use Twig\Error\LoaderError;

final class TutorialRenderer
{
    public function __construct(private readonly Environment $twig) {}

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
            ]);
        } catch (LoaderError $e) {
            throw new \RuntimeException("Missing tutorial template: {$template}", previous: $e);
        }
    }
}
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php`
Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Service/TutorialRenderer.php tests/Unit/Service/TutorialRendererTest.php
git commit -m "feat(service): TutorialRenderer driving Twig templates"
```

---

## Phase 4 — HTTP layer (Controllers + Front Controller)

### Task 16: Base layout + home template

**Files:**
- Create: `templates/layouts/base.html.twig`
- Create: `templates/home.html.twig`
- Create: `templates/partials/alert.html.twig`
- Create: `templates/partials/tutorial_feedback.html.twig`

- [ ] **Step 1: Write `templates/layouts/base.html.twig`**

```twig
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{% block title %}Configuração de e-mail{% endblock %}</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/select2/select2-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sweetalert/sweet-alert.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/origin/css/style.css') }}">
    {% block head %}{% endblock %}
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12 text-center">
            <a href="{{ base_url }}">
                <img src="https://www.hostnet.com.br/wiki/skins/common/images/logo_hostnet_ori.png"
                     alt="Hostnet" class="logo">
            </a>
        </div>
    </div>
    <div class="row">
        <div class="container">
            {% block content %}{% endblock %}
        </div>
    </div>
</div>
<footer class="footer text-center well">
    <p>&copy; 2000-{{ "now"|date("Y") }} Hostnet. Todos os direitos reservados.</p>
</footer>

<script src="{{ asset('assets/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('assets/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/select2/select2.min.js') }}"></script>
<script src="{{ asset('assets/select2/pt-BR.js') }}"></script>
<script src="{{ asset('assets/sweetalert/sweet-alert.min.js') }}"></script>
<script src="{{ asset('assets/origin/js/script.js') }}"></script>
{% block scripts %}{% endblock %}
</body>
</html>
```

- [ ] **Step 2: Write `templates/home.html.twig`**

```twig
{% extends 'layouts/base.html.twig' %}

{% block content %}
<div class="row">
    <div class="col-md-10 col-md-offset-1">
        <form id="tutorial-form" class="form-horizontal" method="post" action="{{ base_url }}/tutorial">
            <div class="col-md-12">
                <div class="form-group">
                    <div class="col-md-3">
                        <label for="tutorialSelector" class="control-label">Selecione o tutorial</label>
                    </div>
                    <div class="col-md-9">
                        <select id="tutorialSelector" name="tutorial" class="form-control select2">
                            <option></option>
                            {% if isMobile %}
                                {% for t in tutorials %}
                                    <option value="{{ t.id }}" {{ t.id == selectedTutorialId ? 'selected' }}>{{ t.name }}</option>
                                {% endfor %}
                            {% else %}
                                {% for group in groups %}
                                    <optgroup label="{{ group.name }}">
                                        {% for t in tutorialsByGroup[group.id] ?? [] %}
                                            <option value="{{ t.id }}" {{ t.id == selectedTutorialId ? 'selected' }}>{{ t.name }}</option>
                                        {% endfor %}
                                    </optgroup>
                                {% endfor %}
                            {% endif %}
                        </select>
                    </div>
                </div>
            </div>
            <div class="col-md-12">
                <div class="form-group">
                    <div class="col-md-3">
                        <label for="emailField" class="control-label">Informe o endereço de e-mail</label>
                    </div>
                    <div class="col-md-9">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-envelope-o"></i></span>
                            <input id="emailField" name="email" class="form-control" type="email" value="{{ selectedEmail }}">
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-12">
                <button class="btn btn-success btn-generate btn-block" type="submit">
                    <i class="fa fa-cogs"></i> Gerar tutorial
                </button>
            </div>
        </form>
    </div>
    <div id="tutorialBox" class="col-md-12 hidden"></div>
</div>

<link rel="stylesheet" href="{{ asset('assets/lightbox/lightbox.css') }}">
<script src="{{ asset('assets/lightbox/lightbox.min.js') }}"></script>
{% endblock %}
```

- [ ] **Step 3: Write `templates/partials/alert.html.twig`**

```twig
<div class="alert alert-{{ type|default('danger') }}">
    <i class="fa fa-exclamation-circle fa-lg"></i>
    <span class="close" data-dismiss="alert">&times;</span>
    {{ message|raw }}
</div>
```

- [ ] **Step 4: Write `templates/partials/tutorial_feedback.html.twig`**

```twig
<div class="utilidade-tutorial">
    <div class="well">
        <p>Este tutorial lhe foi útil?</p>
        <form onsubmit="return false" class="form-inline">
            <label><input type="radio" name="util" value="true"> Sim&nbsp;&nbsp;&nbsp;</label>
            <label><input type="radio" name="util" value="false"> Não</label>
            <input type="hidden" name="log" value="{{ logHash }}">
        </form>
    </div>
</div>
```

- [ ] **Step 5: Commit**

```bash
git add templates/layouts templates/home.html.twig templates/partials
git commit -m "feat(templates): base layout, home form, alert + feedback partials"
```

---

### Task 17: `HomeController`

**Files:**
- Create: `src/Controller/HomeController.php`
- Test: `tests/Integration/HomeControllerTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Controller\HomeController;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Repository\GroupRepository;
use EmailConfig\Repository\TutorialRepository;
use EmailConfig\Service\MobileDetector;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class HomeControllerTest extends TestCase
{
    public function test_renders_home_with_groups_for_desktop(): void
    {
        $groupRepo = $this->createMock(GroupRepository::class);
        $groupRepo->method('all')->willReturn([
            new TutorialGroup(1, 'Mobile'),
            new TutorialGroup(2, 'Desktop'),
        ]);
        $tutRepo = $this->createMock(TutorialRepository::class);
        $tutRepo->method('publishedInGroup')->willReturnCallback(
            static fn (int $g) => $g === 1
                ? [new Tutorial(10, 'iPhone', 1, TutorialStatus::OK)]
                : [new Tutorial(20, 'Outlook', 2, TutorialStatus::OK)],
        );
        $tutRepo->method('published')->willReturn([]);

        $detector = $this->createMock(MobileDetector::class);
        $detector->method('isMobile')->willReturn(false);

        $twig = new Environment(new ArrayLoader([
            'home.html.twig' => 'groups={{ groups|length }} iPhoneListed={{ "iPhone" in tutorialsByGroup[1]|map(t => t.name) ? "yes" : "no" }} email={{ selectedEmail }} selected={{ selectedTutorialId }}',
        ]));

        $controller = new HomeController($tutRepo, $groupRepo, $detector, $twig, 'http://localhost', '');
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/?tutorial=10&email=foo@bar.com')
            ->withQueryParams(['tutorial' => '10', 'email' => 'foo@bar.com'])
            ->withHeader('User-Agent', 'Macintosh');
        $response = $controller(
            $request,
            (new ResponseFactory())->createResponse(),
        );

        $body = (string) $response->getBody();
        self::assertStringContainsString('groups=2', $body);
        self::assertStringContainsString('iPhoneListed=yes', $body);
        self::assertStringContainsString('email=foo@bar.com', $body);
        self::assertStringContainsString('selected=10', $body);
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Integration/HomeControllerTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `HomeController`**

```php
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
        private readonly string $assetsBase,
    ) {}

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
            'assets_base' => $this->assetsBase,
            'isMobile' => $isMobile,
            'groups' => $groups,
            'tutorialsByGroup' => $tutorialsByGroup,
            'tutorials' => $isMobile ? $this->tutorials->published() : [],
            'selectedTutorialId' => isset($query['tutorial']) ? (int) $query['tutorial'] : null,
            'selectedEmail' => (string) ($query['email'] ?? ''),
        ]);
        $res->getBody()->write($html);
        return $res->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
```

- [ ] **Step 4: Add the `asset()` Twig function**

Open `src/Twig/OverlayExtension.php` and extend `getFunctions()` with a third entry:

```php
            new TwigFunction('asset', fn (string $path): string =>
                rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/'),
            ),
```

Update the constructor to also accept `string $baseUrl`:

```php
    public function __construct(
        private readonly ImageOverlayService $service,
        private readonly string $publicOriginalsUrl,
        private readonly string $baseUrl,
    ) {}
```

Update the existing test `tests/Unit/Twig/OverlayExtensionTest.php` to pass a third constructor arg (e.g. `'http://localhost/'`) wherever `OverlayExtension` is instantiated, and add a test asserting `asset('assets/foo.css')` returns `'http://localhost/assets/foo.css'`.

Also update the container binding in `ContainerFactory` (Task 14, Step 5) to pass the third argument:

```php
$twig->addExtension(new \EmailConfig\Twig\OverlayExtension(
    $svc,
    rtrim($c->baseUrl(), '/') . '/assets/originals/',
    $c->baseUrl(),
));
```

- [ ] **Step 5: Re-run extension test, then the controller test**

Run: `vendor/bin/phpunit tests/Unit/Twig/OverlayExtensionTest.php tests/Integration/HomeControllerTest.php`
Expected: both PASS.

- [ ] **Step 6: Commit**

```bash
git add src/Controller/HomeController.php src/Twig/OverlayExtension.php tests/Integration/HomeControllerTest.php tests/Unit/Twig/OverlayExtensionTest.php
git commit -m "feat(controller): HomeController + asset() Twig function"
```

---

### Task 18: `TutorialController`

**Files:**
- Create: `src/Controller/TutorialController.php`
- Test: `tests/Integration/TutorialControllerTest.php`

This controller handles POST `/tutorial`. It validates input, calls `DomainChecker`, renders via `TutorialRenderer`, logs via `LogRepository`, and appends the feedback partial.

- [ ] **Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Controller\TutorialController;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Repository\LogRepository;
use EmailConfig\Repository\TutorialRepository;
use EmailConfig\Service\DomainChecker;
use EmailConfig\Service\TutorialRenderer;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TutorialControllerTest extends TestCase
{
    public function test_invalid_email_returns_alert(): void
    {
        $controller = $this->makeController(
            tutorialExists: true,
            domainResolves: true,
            renderHtml: 'TUTORIAL_HTML',
        );

        $response = $controller(
            $this->postRequest(['email' => 'not-an-email', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );

        self::assertStringContainsString('E-mail inv', (string) $response->getBody());
    }

    public function test_missing_tutorial_returns_alert(): void
    {
        $controller = $this->makeController(true, true, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('Favor selecionar um tutorial', (string) $response->getBody());
    }

    public function test_unknown_tutorial_returns_alert(): void
    {
        $controller = $this->makeController(false, true, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => '999']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('Tutorial inexistente', (string) $response->getBody());
    }

    public function test_dns_failure_returns_dns_alert(): void
    {
        $controller = $this->makeController(true, false, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('DNS', (string) $response->getBody());
    }

    public function test_success_renders_tutorial_and_feedback(): void
    {
        $controller = $this->makeController(true, true, 'TUTORIAL_BODY');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringContainsString('TUTORIAL_BODY', $body);
        self::assertStringContainsString('logHash=', $body);
    }

    private function postRequest(array $body): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequestFactory())
            ->createServerRequest('POST', '/tutorial')
            ->withParsedBody($body)
            ->withHeader('X-Forwarded-For', '10.0.0.5');
    }

    private function makeController(bool $tutorialExists, bool $domainResolves, string $renderHtml): TutorialController
    {
        $tutRepo = $this->createMock(TutorialRepository::class);
        $tutRepo->method('exists')->willReturn($tutorialExists);
        $tutRepo->method('find')->willReturn(new Tutorial(4, 'iPhone', 1, TutorialStatus::OK));

        $domain = $this->createMock(DomainChecker::class);
        $domain->method('resolves')->willReturn($domainResolves);

        $renderer = $this->createMock(TutorialRenderer::class);
        $renderer->method('render')->willReturn($renderHtml);

        $logs = $this->createMock(LogRepository::class);
        $logs->method('record')->willReturn(42);

        $twig = new Environment(new ArrayLoader([
            'partials/alert.html.twig' => '{{ message|raw }}',
            'partials/tutorial_feedback.html.twig' => 'logHash={{ logHash }}',
        ]));

        return new TutorialController($tutRepo, $renderer, $domain, $logs, $twig);
    }
}
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Integration/TutorialControllerTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `TutorialController`**

```php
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
    ) {}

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

        $ip = $req->getHeaderLine('X-Forwarded-For') ?: ($req->getServerParams()['REMOTE_ADDR'] ?? '');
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
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Integration/TutorialControllerTest.php`
Expected: PASS (5 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Controller/TutorialController.php tests/Integration/TutorialControllerTest.php
git commit -m "feat(controller): TutorialController with DNS check, render, log"
```

---

### Task 19: `AnalyticsController`

**Files:**
- Create: `src/Controller/AnalyticsController.php`
- Test: `tests/Integration/AnalyticsControllerTest.php`

- [ ] **Step 1: Write the failing test**

```php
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
```

- [ ] **Step 2: Run test, verify it fails**

Run: `vendor/bin/phpunit tests/Integration/AnalyticsControllerTest.php`
Expected: FAIL — class not found.

- [ ] **Step 3: Implement `AnalyticsController`**

```php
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
    ) {}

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
```

- [ ] **Step 4: Run test, verify it passes**

Run: `vendor/bin/phpunit tests/Integration/AnalyticsControllerTest.php`
Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Controller/AnalyticsController.php tests/Integration/AnalyticsControllerTest.php
git commit -m "feat(controller): AnalyticsController for feedback votes"
```

---

### Task 20: `App` bootstrap + routes + front controller

**Files:**
- Create: `src/Bootstrap/App.php`
- Create: `public/index.php`

- [ ] **Step 1: Implement `src/Bootstrap/App.php`**

```php
<?php
declare(strict_types=1);

namespace EmailConfig\Bootstrap;

use EmailConfig\Controller\AnalyticsController;
use EmailConfig\Controller\HomeController;
use EmailConfig\Controller\TutorialController;
use Slim\App as SlimApp;
use Slim\Factory\AppFactory;

final class App
{
    /** @param array<string, string> $env */
    public static function create(array $env): SlimApp
    {
        $container = ContainerFactory::create($env);
        AppFactory::setContainer($container);
        $app = AppFactory::create();

        $app->addRoutingMiddleware();
        $app->addErrorMiddleware(
            displayErrorDetails: ($env['APP_DEBUG'] ?? 'false') === 'true',
            logErrors: true,
            logErrorDetails: true,
        );
        $app->addBodyParsingMiddleware();

        $app->get('/', HomeController::class);
        $app->post('/tutorial', TutorialController::class);
        $app->post('/analytics', AnalyticsController::class);

        return $app;
    }
}
```

- [ ] **Step 2: Implement `public/index.php`**

```php
<?php
declare(strict_types=1);

use EmailConfig\Bootstrap\App;

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

App::create($_ENV)->run();
```

- [ ] **Step 3: Bind controllers in container**

Open `src/Bootstrap/ContainerFactory.php` and add to the definitions:

```php
            \EmailConfig\Controller\HomeController::class => static fn (
                \EmailConfig\Repository\TutorialRepository $t,
                \EmailConfig\Repository\GroupRepository $g,
                \EmailConfig\Service\MobileDetector $m,
                \Twig\Environment $twig,
                Config $c,
            ) => new \EmailConfig\Controller\HomeController(
                $t, $g, $m, $twig, $c->baseUrl(), rtrim($c->baseUrl(), '/') . '/',
            ),
            \EmailConfig\Controller\TutorialController::class => \DI\autowire(),
            \EmailConfig\Controller\AnalyticsController::class => \DI\autowire(),
            \EmailConfig\Service\TutorialRenderer::class => \DI\autowire(),
```

- [ ] **Step 4: Boot the app via the built-in server**

Run (from the project root, in another shell or background):
```
cp .env.example .env
php -S 127.0.0.1:8000 -t public/
```
Then `curl -I http://127.0.0.1:8000/` should return `200 OK` once the DB exists (or `500` cleanly if it doesn't — which is acceptable here; we'll wire fixtures in Task 23). Stop the server.

- [ ] **Step 5: Commit**

```bash
git add src/Bootstrap/App.php src/Bootstrap/ContainerFactory.php public/index.php
git commit -m "feat(http): front controller + Slim routes + app bootstrap"
```

---

## Phase 5 — Tutorial templates (port from legacy `view/tutoriais/*.php`)

### Task 21: Convert tutorial 1 (BlackBerry — text only)

**Files:**
- Create: `templates/tutorials/1.html.twig`
- Delete (later, Task 27): `view/tutoriais/1.php`

Legacy file is text-only: bold email, mbox.domain, smtp.domain, accountUser.

- [ ] **Step 1: Write `templates/tutorials/1.html.twig`**

```twig
<p>Acesse o endereço a seguir e consulte as informações de configurações do aparelho de acordo com o seu modelo:
    <a rel="nofollow" target="_blank" href="http://br.blackberry.com/services/internet/email.jsp#tab_tab_email_setup">http://br.blackberry.com/services/internet/email.jsp#tab_tab_email_setup</a>.
</p>

<h4>Seguem as configurações que geralmente são necessárias:</h4>
<pre>
Endereço de e-mail no formato: <b>{{ email }}</b>

Servidor de entrada: <b>mbox.{{ domain }}</b>

Servidor de saída: <b>smtp.{{ domain }}</b>

Nome da conta no formato: <b>{{ accountUser }}</b>

Senha: <b>senha do seu e-mail</b>
</pre>

<p>O nome da conta de e-mail sempre é no formato: "usuario<strong>=</strong>seuwebsite.com".
   Por exemplo, se a sua conta de e-mail é: "{{ email }}", sua conta de e-mail a ser configurada será: "{{ accountUser }}".</p>
<p>Observe que é similar ao endereço de e-mail, porém com o sinal de igualdade ( <strong>=</strong> ) no lugar do sinal arroba ( <strong>@</strong> ).</p>
<p>Caso exista alguma dúvida adicional quanto à configuração do serviço de e-mails neste celular, favor entre em contato com sua operadora de telefonia celular.</p>
```

- [ ] **Step 2: Write a smoke render test**

Append to `tests/Unit/Service/TutorialRendererTest.php` a new method:

```php
    public function test_renders_real_blackberry_template_with_full_twig_env(): void
    {
        $twig = new Environment(new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../../templates'));
        $renderer = new TutorialRenderer($twig);

        $html = $renderer->render(
            new Tutorial(1, 'BlackBerry', 1, TutorialStatus::OK),
            EmailAddress::fromString('jorge@example.com'),
        );
        self::assertStringContainsString('mbox.example.com', $html);
        self::assertStringContainsString('jorge=example.com', $html);
    }
```

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php`
Expected: all PASS.

- [ ] **Step 3: Commit**

```bash
git add templates/tutorials/1.html.twig tests/Unit/Service/TutorialRendererTest.php
git commit -m "feat(template): port tutorial 1 (BlackBerry) to Twig"
```

---

### Task 22: Port tutorials 2 and 4 (image overlays)

**Files:**
- Create: `templates/tutorials/2.html.twig`
- Create: `templates/tutorials/4.html.twig`

These two are representative: tutorial 2 (Android Gmail) and tutorial 4 (iPhone) both use the `overlay()` and `static_image()` Twig helpers heavily. Use them as the model when porting tutorials 3 and 5–22 in Task 23.

- [ ] **Step 1: Write `templates/tutorials/2.html.twig`**

Based on `view/tutoriais/2.php`. Each call to the legacy `image()`, `imagecreatefrompng(...)+imagestring(...)+image(getBase64FromGeneration())` block becomes either a `<img src="{{ static_image(...) }}">` or a `<img src="{{ overlay(...) }}">`.

```twig
<p>Primeiramente, abra seu aplicativo do <b>GMail</b></p>
<a href="{{ static_image(tutorialDir ~ '/img1.png') }}" data-lightbox="img"><img src="{{ static_image(tutorialDir ~ '/img1.png') }}"></a>

<p>Na próxima tela, aperte no menu.</p>
<a href="{{ static_image(tutorialDir ~ '/img2.png') }}" data-lightbox="img"><img src="{{ static_image(tutorialDir ~ '/img2.png') }}"></a>

<p>Desça até encontrar a opção configurações.</p>
<a href="{{ static_image(tutorialDir ~ '/img3.png') }}" data-lightbox="img"><img src="{{ static_image(tutorialDir ~ '/img3.png') }}"></a>

<p>Na próxima tela, aperte em adicionar conta.</p>
<a href="{{ static_image(tutorialDir ~ '/img4.png') }}" data-lightbox="img"><img src="{{ static_image(tutorialDir ~ '/img4.png') }}"></a>

<p>Na próxima tela selecione a opção "Pessoal (IMAP/POP)"</p>
<a href="{{ static_image(tutorialDir ~ '/img5.png') }}" data-lightbox="img"><img src="{{ static_image(tutorialDir ~ '/img5.png') }}"></a>

<p>Na próxima tela será exibido para preencher o e-mail. Preencha com {{ email }} e logo após clique em "Configuração avançada".</p>
<img src="{{ overlay(tutorialDir ~ '/img6.png', [{text: email, x: 39, y: 283}]) }}">

<p>Na próxima tela escolha o servidor de entrada de acordo com as suas necessidades e clique em "Próximo".</p>
<ul>
    <li><b>IMAP</b>: Protocolo IMAP faz uma cópia de suas mensagens do servidor para seu dispositivo.</li>
    <li><b>POP3</b>: Protocolo POP3 baixa e logo após remove todos as mensagens em seu servidor.</li>
</ul>
<p>No exemplo abaixo optei por <b>IMAP</b>.</p>
<img src="{{ overlay(tutorialDir ~ '/img7.png', [{text: email, x: 9, y: 190, font: 5, color: [255,255,255]}]) }}">

<p>Digite sua senha e clique em próximo.</p>
<img src="{{ overlay(tutorialDir ~ '/img8.png', [{text: email, x: 9, y: 190, font: 5, color: [255,255,255]}]) }}">

<p>Preencha os dados de seu servidor de entrada conforme mostra abaixo:</p>
<ul>
    <li>Nome de usuário: <b>{{ accountUser }}</b></li>
    <li>Servidor: <b>mbox.{{ domain }}</b></li>
    <li>Porta: <b>143</b></li>
    <li>Tipo de segurança: <b>Nenhuma</b></li>
</ul>
<p>Após isso, clique em avançar</p>
<img src="{{ overlay(tutorialDir ~ '/img9.png', [
    {text: accountUser, x: 39, y: 135},
    {text: 'mbox.' ~ domain, x: 39, y: 303}
]) }}">

<p>Preencha os dados de seu servidor de saída conforme mostra abaixo:</p>
<ul>
    <li>Servidor de saída: <b>smtp.{{ domain }}</b></li>
    <li>Porta: <b>587</b></li>
    <li>Exigir login: <b>Deixe marcado</b></li>
    <li>Tipo de segurança: <b>Nenhuma</b></li>
    <li>Nome de usuário: <b>{{ accountUser }}</b></li>
</ul>
<p>Após isso, clique em avançar</p>
<img src="{{ overlay(tutorialDir ~ '/img10.png', [
    {text: accountUser, x: 39, y: 133},
    {text: 'smtp.' ~ domain, x: 39, y: 386}
]) }}">

<p>Esta próxima configuração é totalmente pessoal. Deixaremos a configuração padrão neste caso. Após personalizar as configurações de sua conta, clique em avançar.</p>
<a href="{{ static_image(tutorialDir ~ '/img11.png') }}" data-lightbox="img"><img src="{{ static_image(tutorialDir ~ '/img11.png') }}"></a>

<p>Preencha o nome para que identifique sua conta e o nome que será exibido em suas mensagens para que outras pessoas o identifiquem respectivamente.</p>
<img src="{{ overlay(tutorialDir ~ '/img12.png', [
    {text: contaId,     x: 39, y: 313},
    {text: accountName, x: 39, y: 375}
]) }}">

<p>Pronto! Sua conta foi configurada com sucesso.</p>
```

- [ ] **Step 2: Write `templates/tutorials/4.html.twig`**

Based on `view/tutoriais/4.php`. The legacy file uses absolute wiki URLs for some images and overlays for others.

```twig
<p>Para configurar seu iPhone basta acessar o menu e clicar em "<b>Ajustes</b>".</p>
<a href="http://wiki.hostnet.com.br/images/4/4d/1-iphone.png" data-lightbox="img"><img src="http://wiki.hostnet.com.br/images/4/4d/1-iphone.png"></a>

<p>Na próxima tela clique em "<b>Mail, Contatos, Calendários</b>".</p>
<a href="http://wiki.hostnet.com.br/images/c/c6/2-iphone_.png" data-lightbox="img"><img src="http://wiki.hostnet.com.br/images/c/c6/2-iphone_.png"></a>

<p>Logo depois clique em "<b>Adicionar Conta</b>" &gt;&gt; "<b>Outra</b>".</p>
<a href="http://wiki.hostnet.com.br/images/b/bc/33-iphone.png" data-lightbox="img"><img src="http://wiki.hostnet.com.br/images/b/bc/33-iphone.png"></a>
<a href="http://wiki.hostnet.com.br/images/2/2f/44-iphone.png" data-lightbox="img"><img src="http://wiki.hostnet.com.br/images/2/2f/44-iphone.png"></a>

<p>Agora clique em "<b>Adicionar Conta do Mail</b>".</p>
<a href="http://wiki.hostnet.com.br/images/1/1e/5-iphone.png" data-lightbox="img"><img src="http://wiki.hostnet.com.br/images/1/1e/5-iphone.png"></a>

<p>Na próxima tela serão exibidos os seguintes campos:</p>
<p><b>Digite as informações de sua conta</b></p>
<ul>
    <li><b>Nome</b>: {{ accountName }}</li>
    <li><b>Endereço</b>: {{ email }}</li>
    <li><b>Senha</b>: Senha do seu e-mail</li>
    <li><b>Descrição</b>: Exemplo: <b>{{ accountName }}</b></li>
</ul>
<p>Depois aperte a opção "<b>SALVAR</b>".</p>
<img src="{{ overlay(tutorialDir ~ '/Img1.png', [
    {text: accountName, x: 86, y: 71},
    {text: email,       x: 86, y: 100},
    {text: accountName, x: 86, y: 168}
]) }}">

<p>Na próxima tela escolha a opção <b>IMAP</b>. O "<b>Nome</b>, <b>Endereço</b> e <b>Descrição</b>" já estarão preenchidos.</p>
<img src="{{ overlay(tutorialDir ~ '/Img2.png', [
    {text: accountName, x: 86, y: 134},
    {text: email,       x: 86, y: 168},
    {text: accountName, x: 86, y: 203}
]) }}">

<p>Logo abaixo verá os seguintes campos:</p>
<p><b>Servidor de Correio de Entrada</b></p>
<ul>
    <li>No campo "<b>Nome do host</b>" informe: mbox.{{ domain }}</li>
    <li>No campo "<b>Nome do usuário</b>" informe: {{ accountUser }}</li>
    <li>No campo "<b>Senha</b>" informe a senha do seu e-mail.</li>
</ul>
<img src="{{ overlay(tutorialDir ~ '/Img3.png', [
    {text: 'mbox.' ~ domain, x: 114, y: 37},
    {text: accountUser,      x: 127, y: 69}
]) }}">

<p><b>Servidor de Correio de Saída</b></p>
<ul>
    <li>No campo "<b>Nome do host</b>" informe: smtp.{{ domain }}</li>
    <li>No campo "<b>Nome do usuário</b>" informe: {{ accountUser }}</li>
    <li>No campo "<b>Senha</b>" informe a senha do seu e-mail.</li>
</ul>
<img src="{{ overlay(tutorialDir ~ '/Img4.png', [
    {text: 'smtp.' ~ domain, x: 114, y: 37},
    {text: accountUser,      x: 127, y: 70}
]) }}">

<p>Ao clicar em "<b>Salvar</b>", será exibido, depois de alguns segundos, a seguinte mensagem: "<b>Não Foi Possível Conectar Utilizando SSL. Deseja tentar configurar a conta sem SSL?</b>". Basta clicar em "<b>Sim</b>".</p>
<a href="http://wiki.hostnet.com.br/images/0/06/8-iphone.png" data-lightbox="img"><img src="http://wiki.hostnet.com.br/images/0/06/8-iphone.png"></a>

<p>Esta mensagem pode aparecer mais uma vez, então é só clicar em "<b>Sim</b>". Aguarde alguns segundos para a configuração ser concluída.</p>
<img src="{{ overlay(tutorialDir ~ '/Img5.png', [
    {text: 'mbox.' ~ domain, x: 111, y: 130, color: [125,125,125]},
    {text: accountUser,      x: 130, y: 161, color: [125,125,125]},
    {text: 'smtp.' ~ domain, x: 111, y: 263, color: [125,125,125]},
    {text: accountUser,      x: 130, y: 294, color: [125,125,125]}
]) }}">

<p>Pronto seu <b>iPhone</b> está configurado para os servidores da <b>Hostnet</b>. Envie um e-mail para <b>suporte@hostnet.com.br</b> com o assunto teste para certificar que funcionou corretamente.</p>
```

- [ ] **Step 3: Commit**

```bash
git add templates/tutorials/2.html.twig templates/tutorials/4.html.twig
git commit -m "feat(template): port tutorials 2 (Android) and 4 (iPhone)"
```

---

### Task 23: Port remaining tutorials (3, 5–22)

**Files:**
- Create: `templates/tutorials/3.html.twig`, `5.html.twig`, `6.html.twig`, `7.html.twig`, `8.html.twig`, `9.html.twig`, `10.html.twig`, `11.html.twig`, `12.html.twig`, `13.html.twig`, `14.html.twig`, `15.html.twig`, `16.html.twig`, `17.html.twig`, `18.html.twig`, `19.html.twig`, `20.html.twig`, `21.html.twig`, `22.html.twig`

These are mechanical ports following the exact same recipe used in Task 22 for tutorial 2.

- [ ] **Step 1: For each legacy file `view/tutoriais/N.php` (N in {3,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22})**

Read the legacy file. Translate using these rules:

  - `<?= EMAIL_CLI;?>`              → `{{ email }}`
  - `<?= DOMINIO_CLI;?>`            → `{{ domain }}`
  - `<?= NOME_CONTA;?>`             → `{{ accountName }}`
  - `<?= USUARIO_CONTA;?>`          → `{{ accountUser }}`
  - `<?= CONTA_ID;?>`               → `{{ contaId }}`
  - `image('http://...')`           → `<img src="..."> ` wrapped in `<a data-lightbox="img">`
  - `image(TUTORIAL_LINK_ORIGINAL_IMAGES.'foo.png')` → `<img src="{{ static_image(tutorialDir ~ '/foo.png') }}">`
  - `imagecreatefrompng + imagestring × N + imagepng + image(getBase64FromGeneration())` →
    `<img src="{{ overlay(tutorialDir ~ '/foo.png', [{text: ..., x: X, y: Y, color: [r,g,b]}, ...]) }}">`
    Omit the `color` key when the original used `imagecolorallocate($imagem, 0, 0, 0)` (the default).
    Omit the `font` key when the original used font index `2` (the default).

- [ ] **Step 2: For each ported template, verify it renders without errors**

For each N, run:
```
vendor/bin/phpunit --filter test_renders_real_blackberry_template_with_full_twig_env tests/Unit/Service/TutorialRendererTest.php
```
…and add a parameterised test in the same file (replacing the existing one) that iterates over all tutorial ids 1–22 and asserts each renders without exception (overlay calls are stubbed by a fake `ImageOverlayService` set into the Twig env via a `setExtensions()` swap, or — simpler — by registering a `OverlayExtension` constructed with an `ImageOverlayService` mock that returns `'data:image/png;base64,FAKE'`).

Replace the single template smoke test with this expanded version:

```php
    /** @dataProvider tutorialIdProvider */
    public function test_renders_real_template(int $id): void
    {
        $svc = $this->createMock(\EmailConfig\Service\ImageOverlayService::class);
        $svc->method('render')->willReturn('data:image/png;base64,FAKE');

        $twig = new Environment(new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../../templates'));
        $twig->addExtension(new \EmailConfig\Twig\OverlayExtension($svc, 'http://localhost/originals/', 'http://localhost/'));

        $renderer = new TutorialRenderer($twig);
        $html = $renderer->render(
            new Tutorial($id, "name-{$id}", 1, TutorialStatus::OK),
            EmailAddress::fromString('jorge@example.com'),
        );
        self::assertNotSame('', $html);
    }

    public static function tutorialIdProvider(): array
    {
        return array_map(static fn (int $i) => [$i], range(1, 22));
    }
```

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php`
Expected: 22+ PASS.

- [ ] **Step 3: Commit per-batch (suggested 4–5 templates per commit)**

Example:
```bash
git add templates/tutorials/3.html.twig templates/tutorials/5.html.twig templates/tutorials/6.html.twig templates/tutorials/7.html.twig templates/tutorials/8.html.twig
git commit -m "feat(template): port tutorials 3 and 5-8"
```
Repeat until all are committed.

---

## Phase 6 — Asset migration, removal of legacy code, README

### Task 24: Move static assets to `public/assets/`

**Files:**
- Move: `view/headers/bootstrap` → `public/assets/bootstrap`
- Move: `view/headers/bootstrap-sweetalert` → `public/assets/sweetalert`
- Move: `view/headers/font-awesome` → `public/assets/font-awesome`
- Move: `view/headers/jquery` → `public/assets/jquery`
- Move: `view/headers/lightbox` → `public/assets/lightbox`
- Move: `view/headers/origin` → `public/assets/origin`
- Move: `view/headers/select2` → `public/assets/select2`
- Move: `view/images/tutorialImagesOriginal` → `storage/images/originals`

- [ ] **Step 1: Move headers**

Run:
```
mkdir -p public/assets storage/images
git mv view/headers/bootstrap public/assets/bootstrap
git mv view/headers/bootstrap-sweetalert public/assets/sweetalert
git mv view/headers/font-awesome public/assets/font-awesome
git mv view/headers/jquery public/assets/jquery
git mv view/headers/lightbox public/assets/lightbox
git mv view/headers/origin public/assets/origin
git mv view/headers/select2 public/assets/select2
```

- [ ] **Step 2: Move tutorial originals**

Run:
```
git mv view/images/tutorialImagesOriginal storage/images/originals
```

- [ ] **Step 3: Add a public alias so `static_image()` URLs resolve**

Create `public/assets/originals` as a symlink:
```
ln -s ../../storage/images/originals public/assets/originals
```
This keeps original images outside `public/` for separation, but reachable for the browser via the symlink. (On Windows, the implementation can be a tiny PHP fallthrough script in `public/assets/originals/index.php`; on Unix-like systems the symlink is fine.)

- [ ] **Step 4: Smoke test**

Start the dev server (`php -S 127.0.0.1:8000 -t public/`) and run:
```
curl -I http://127.0.0.1:8000/assets/bootstrap/css/bootstrap.min.css
curl -I http://127.0.0.1:8000/assets/originals/1/img1.png   # any existing image
```
Both should return `200 OK`. Stop the server.

- [ ] **Step 5: Commit**

```bash
git add public/assets storage/images
git commit -m "chore(assets): relocate static assets under public/, originals under storage/"
```

---

### Task 25: Delete legacy code

**Files:**
- Delete: `index.php` (root) — replaced by `public/index.php`
- Delete: `includes/` — replaced by `Config\Config` + Twig partials
- Delete: `model/` — replaced by `src/Domain`, `src/Repository`, `src/Service`
- Delete: `view/` (remainder: `tutoriais/`, `controller/`, `jsonData/`, `site/`, `admin/`, leftover `images/`) — replaced by `templates/` + controllers

- [ ] **Step 1: Confirm nothing under `view/` or `model/` is still referenced**

Run: `grep -RIn --exclude-dir=vendor --exclude-dir=.git -E "require.*(view|model|includes)/" .`
Expected: no matches. If any matches remain, fix them before deleting.

- [ ] **Step 2: Remove the legacy directories**

Run:
```
git rm index.php
git rm -r includes
git rm -r model
git rm -r view
```

- [ ] **Step 3: Re-run the entire test suite**

Run: `vendor/bin/phpunit`
Expected: all green.

- [ ] **Step 4: Run PHPStan**

Run: `vendor/bin/phpstan analyse src --level=8`
Expected: 0 errors. Fix any reported issues inline.

- [ ] **Step 5: Run CS-Fixer**

Run: `vendor/bin/php-cs-fixer fix`
Expected: any auto-fixes applied; re-run tests to confirm still green.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "chore: remove legacy index.php, includes/, model/, view/"
```

---

### Task 26: Replace `README.md`

**Files:**
- Modify: `README.md`

- [ ] **Step 1: Overwrite `README.md`**

```markdown
# Email Config Generator

Generates per-user, per-client email configuration tutorials for the Hostnet
hosting service. Originally a 2016 PHP project; rewritten in 2026 as a
namespaced, Composer-autoloaded, test-covered application.

## Stack

- PHP 8.2+
- Slim Framework 4 (PSR-7 routing)
- PHP-DI 7 (PSR-11 container)
- Twig 3 (templating with autoescape)
- PDO MySQL (parameterised queries, no ORM)
- vlucas/phpdotenv (env config)
- Monolog (PSR-3 logging)
- PHPUnit 10, PHPStan level 8, PHP-CS-Fixer (PSR-12)

## Layout

| Path             | Purpose                                                      |
|------------------|--------------------------------------------------------------|
| `public/`        | Web root. `index.php` is the front controller.               |
| `src/`           | PSR-4 `EmailConfig\` namespace.                              |
| `src/Bootstrap/` | `App`, `ContainerFactory`.                                   |
| `src/Config/`    | `Config` env accessor.                                       |
| `src/Controller/`| `HomeController`, `TutorialController`, `AnalyticsController`.|
| `src/Database/`  | PDO wiring.                                                  |
| `src/Domain/`    | `EmailAddress`, `Tutorial`, `TutorialGroup`, `TutorialStatus`.|
| `src/Repository/`| PDO repositories per table.                                  |
| `src/Service/`   | `TutorialRenderer`, `ImageOverlayService`, `DomainChecker`, `MobileDetector`. |
| `src/Twig/`      | `OverlayExtension` exposing `overlay()`, `static_image()`, `asset()`. |
| `templates/`     | Twig templates (layouts, partials, one per tutorial).        |
| `database/`      | `schema.sql`.                                                |
| `storage/`       | Original tutorial images + generated tmp images.             |
| `var/`           | Logs and Twig cache.                                         |
| `tests/`         | PHPUnit unit + integration tests.                            |

## Design notes

- **Front Controller** (`public/index.php`) bootstraps Slim with a DI container.
- **Dependency Injection** via PHP-DI — only `ContainerFactory` knows about concrete bindings.
- **Repository pattern** isolates SQL behind small interfaces per table.
- **Value Object** (`EmailAddress`) centralises the parsing of `local`, `domain`,
  `accountName`, `accountUser`, `contaId` (previously scattered as global constants).
- **Twig autoescape** kills the legacy XSS holes.
- **Prepared statements** kill the legacy SQL injection holes.
- **No secrets in source** — DB credentials live in `.env` (see `.env.example`).
- **Strategy via Twig function** — image overlays are declared in templates as data
  (`overlay('foo.png', [{text, x, y}])`) and rendered by `ImageOverlayService`.

## Setup

```bash
composer install
cp .env.example .env
# Edit .env with your local DB credentials.
mysql -u root -p < database/schema.sql
php -S 127.0.0.1:8000 -t public/
```

Then visit http://127.0.0.1:8000/.

## Testing

```bash
composer test        # PHPUnit
composer stan        # PHPStan level 8
composer cs          # Code style check (PSR-12)
composer cs-fix      # Auto-fix code style
```

## Adding a new tutorial

1. `INSERT` a row into `CE_tutoriais` with the new id `N` and `status='OK'`.
2. Drop the original PNG screenshots under `storage/images/originals/N/`.
3. Create `templates/tutorials/N.html.twig` using `{{ email }}`, `{{ domain }}`, etc.,
   plus `{{ static_image(...) }}` for plain screenshots and `{{ overlay(...) }}` for
   ones with rendered text. Existing templates 2 and 4 are good references.

## License

MIT.
```

- [ ] **Step 2: Commit**

```bash
git add README.md
git commit -m "docs: rewrite README for modernised architecture"
```

---

### Task 27: End-to-end manual smoke test

**Files:**
- (no code changes)

- [ ] **Step 1: Boot the dev server**

Run: `php -S 127.0.0.1:8000 -t public/`
Expected: server starts, no errors in console.

- [ ] **Step 2: Visit the home page**

Open `http://127.0.0.1:8000/` in a browser.
Expected: home form renders, select2 dropdown populated with the tutorials from your DB grouped by `CE_grupos`.

- [ ] **Step 3: Generate a tutorial**

Pick tutorial 1 (BlackBerry, no overlays) and submit with `test@example.com`. Expected: text replaces `{{ email }}`, `{{ domain }}`, etc., correctly; the feedback widget appears below.

- [ ] **Step 4: Generate a tutorial with overlays**

Pick tutorial 4 (iPhone). Expected: images render with the email overlaid where the legacy code placed them. Visually compare against a screenshot of the legacy output for one or two images to confirm coordinates were transcribed correctly.

- [ ] **Step 5: Submit a feedback vote**

In the browser dev tools, POST `{log: "<the hash from the rendered hidden input>", f: "true"}` to `/analytics`. Expected: `204 No Content`. Check `CE_analytics` for the new row.

- [ ] **Step 6: Stop the server**

Note any deviations from the legacy behaviour and fix them as small follow-up commits before declaring the rewrite complete.

- [ ] **Step 7: Final commit (only if fixes were needed)**

```bash
git add -A
git commit -m "fix: address smoke-test findings"
```

---

## Self-Review (for the plan author)

After this plan was drafted, the following self-checks were applied:

**1. Spec coverage:** Every behaviour exercised by the legacy code is covered:

- Tutorial listing (mobile vs desktop) → Task 17
- Tutorial generation with image overlays → Tasks 13–15, 22–23
- DNS check on domain → Task 12
- Logging → Task 10
- Analytics feedback vote → Tasks 10, 19
- Asset serving → Task 24
- Schema → Task 5
- Composer/PSR-4/namespaces → Tasks 1, 6–10
- DI/Front Controller → Tasks 4, 20
- Documentation → Task 26

Out of scope (explicitly): the dead `FTP` class, the broken `usuario::isLoged()`/`view/admin/login.php` placeholder, the unused `view/jsonData/gerar.tutorial.php` (empty file), and the empty `includes/definitionsToTutorial.php`. These were stubs in 2016 and have no working implementation to port.

**2. Placeholder scan:** Every step shows the actual code or command. Task 23 is a template loop, but it specifies an exact mechanical translation rule rather than "port the rest similarly" hand-waving, and pairs each batch with a parameterised PHPUnit test that fails until every template renders.

**3. Type consistency:** Class names, method signatures, and property names referenced across tasks were checked: `Config::baseUrl()`, `Config::dbTablePrefix()`, `EmailAddress::fromString()`, `EmailAddress::$accountName`/`$accountUser`/`$contaId`, `TutorialRepository::exists()/find()/published()/publishedInGroup()`, `LogRepository::record()/findByHash()`, `AnalyticsRepository::recordVote()`, `DomainChecker::resolves()`, `MobileDetector::isMobile()`, `ImageOverlayService::render()`, `OverlayExtension` constructor takes (`ImageOverlayService`, `$publicOriginalsUrl`, `$baseUrl`), `TutorialRenderer::render(Tutorial, EmailAddress)`. All match between definitions and call sites.
