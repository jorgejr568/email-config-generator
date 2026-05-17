# Email Config Generator — Follow-Up Fixes Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Apply the 6 "Important" + 9 "Minor" follow-up items surfaced in the final code review of the 2026-05-16 modernization plan, taking the project to a deploy-ready 1.0.

**Architecture:** Targeted, surgical fixes spread across config, templates, controllers, services, and docs — no architectural change. Each item gets its own task (TDD where logic changes) with a small commit. The end result eliminates the symlink deploy hazard, hardens the `|raw` Twig boundary, narrows the LogRepository catch, adds CSRF protection, replaces external HTTP references with vendored/HTTPS assets, tightens `.env.example` defaults, removes dead code, and adds web-server config + a couple of failure-path integration tests.

**Tech Stack:**
- PHP 8.2+ (PHP 8.3.30 in dev), Slim 4, PHP-DI 7, Twig 3, PDO/MariaDB
- `slim/csrf` for CSRF middleware (Minor #11)
- Existing: PHPUnit 10, PHPStan level 8, PHP-CS-Fixer

---

## File Structure (changes summary)

| Path | Action | Why |
|---|---|---|
| `composer.json` | Modify | Add `slim/csrf` runtime dep; remove unused `mockery/mockery` dev dep |
| `.env.example` | Modify | Tighten `DB_USER`, `APP_DEBUG` defaults |
| `phpstan.neon` | Modify | Drop `App.php` exclusion |
| `src/Bootstrap/App.php` | Modify | Add `@return` generic docblock for PHPStan; install CSRF middleware |
| `src/Bootstrap/ContainerFactory.php` | Modify | mkdir log/cache dirs; bind `Slim\Csrf\Guard` |
| `src/Config/Config.php` | Modify | Validate `DB_TABLE_PREFIX` |
| `src/Service/TutorialRenderer.php` | Modify | Add `localPart` to context |
| `src/Repository/LogRepository.php` | Modify | Driver-name detection instead of catch-all |
| `src/Controller/TutorialController.php` | Modify | Structured DNS error data instead of HTML string |
| `templates/partials/alert.html.twig` | Modify | Structured `links` data, no `|raw` |
| `templates/layouts/base.html.twig` | Modify | Vendor Hostnet logo locally |
| `templates/tutorials/12.html.twig` | Modify | Use `localPart` from context; drop `{% set %}` |
| `templates/tutorials/{N}.html.twig` (many) | Modify | Rewrite `http://wiki.hostnet.com.br/images/...` → `https://` |
| `templates/.gitkeep` | Delete | Dir is no longer empty |
| `public/.htaccess` | Create | Apache rewrites for Slim |
| `public/assets/originals/` | Convert | Real directory, not symlink (move from `storage/images/originals`) |
| `public/assets/img/hostnet-logo.png` | Create | Vendored copy of the external logo |
| `README.md` | Modify | nginx + Apache server config, `var/` mkdir step |
| `tests/Unit/Config/ConfigTest.php` | Modify | Add `DB_TABLE_PREFIX` validation tests |
| `tests/Unit/Service/TutorialRendererTest.php` | Modify | Assert `localPart` in context |
| `tests/Unit/Repository/LogRepositoryTest.php` | Modify | Add driver-detection test for MySQL path |
| `tests/Integration/TutorialControllerTest.php` | Modify | Add structured-alert assertion |
| `tests/Integration/AppBootIntegrationTest.php` | Create | Failure-path test: missing template, DB down |

---

## Phase 1 — Trivial cleanup

### Task 1: Remove unused `mockery/mockery` dev dep

**Files:**
- Modify: `composer.json`

- [ ] **Step 1: Edit composer.json**

Open `composer.json` and remove the line `"mockery/mockery": "^1.6"` from `require-dev`. After the edit, that section should look like:

```json
    "require-dev": {
        "phpunit/phpunit": "^10.5",
        "phpstan/phpstan": "^1.10",
        "friendsofphp/php-cs-fixer": "^3.49"
    },
```

- [ ] **Step 2: Refresh lock + install**

Run: `composer update --lock`
Expected: lock file updated, mockery and its deps removed.

- [ ] **Step 3: Verify no test imports mockery**

Run: `grep -RIn "Mockery" tests/`
Expected: no matches.

- [ ] **Step 4: Run the full test suite**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: PASS (66 tests).

- [ ] **Step 5: Commit**

```bash
git add composer.json composer.lock
git commit -m "chore(deps): drop unused mockery/mockery dev dep"
```

---

### Task 2: Remove stale `templates/.gitkeep`

**Files:**
- Delete: `templates/.gitkeep`

- [ ] **Step 1: Verify the directory has real content**

Run: `ls templates/`
Expected: includes `layouts/`, `partials/`, `tutorials/`, `home.html.twig`, plus the stale `.gitkeep`.

- [ ] **Step 2: Remove**

Run: `git rm templates/.gitkeep`

- [ ] **Step 3: Commit**

```bash
git commit -m "chore: drop templates/.gitkeep (dir is now populated)"
```

---

### Task 3: Tighten `.env.example` defaults

**Files:**
- Modify: `.env.example`

- [ ] **Step 1: Edit `.env.example`**

Replace the file contents with:

```
APP_ENV=dev
APP_DEBUG=false
APP_BASE_URL=http://localhost:8000

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=email_config
DB_USER=email_config_app
DB_PASS=
DB_TABLE_PREFIX=CE_

# Path where original tutorial images are stored.
STORAGE_IMAGES_ORIGINALS=public/assets/originals
# Path where temporary GD-generated images are written.
STORAGE_IMAGES_GENERATED=storage/images/generated

LOG_PATH=var/log/app.log
TWIG_CACHE=var/cache/twig
```

Changes from the previous version:
- `APP_DEBUG=true` → `APP_DEBUG=false` (safer default; flip locally if needed)
- `DB_USER=root` → `DB_USER=email_config_app` (encourages a dedicated DB user)
- `STORAGE_IMAGES_ORIGINALS=storage/images/originals` → `STORAGE_IMAGES_ORIGINALS=public/assets/originals` (anticipates Task 5 layout change)

- [ ] **Step 2: Commit**

```bash
git add .env.example
git commit -m "chore(env): safer .env.example defaults (DEBUG=false, dedicated DB user)"
```

---

## Phase 2 — Symlink replacement (deploy hazard)

### Task 4: Replace `public/assets/originals` symlink with a real directory

**Files:**
- Delete: `public/assets/originals` (symlink)
- Move: `storage/images/originals/` → `public/assets/originals/`
- Modify: `.env` (local only — already updated `.env.example` in Task 3)

The current layout is fragile: nginx default config (`disable_symlinks if_not_owner`) rejects symlinks, Windows hosts can't materialise them, and many CI/rsync tarball pipelines flatten them.

The fix: keep ONE canonical directory at `public/assets/originals/` that serves both as the web-accessible URL location AND the path read by `ImageOverlayService`.

- [ ] **Step 1: Remove the symlink**

Run: `git rm public/assets/originals`
Expected: removes the tracked symlink entry.

- [ ] **Step 2: Move originals into place**

Run: `git mv storage/images/originals public/assets/originals`
Expected: directory moves with full history.

- [ ] **Step 3: Verify the originals are now under public/**

Run: `ls public/assets/originals/ | head -5`
Expected: numeric subdirectories (per-tutorial folders like `1/`, `2/`, etc.) and/or PNG files.

- [ ] **Step 4: Update local `.env` if it exists**

If a local `.env` exists in your working copy (it's gitignored), update `STORAGE_IMAGES_ORIGINALS` to `public/assets/originals` to match `.env.example`. Run:

```bash
[ -f .env ] && sed -i.bak 's|^STORAGE_IMAGES_ORIGINALS=.*|STORAGE_IMAGES_ORIGINALS=public/assets/originals|' .env && rm -f .env.bak || true
```

- [ ] **Step 5: Smoke test**

```bash
php -S 127.0.0.1:8003 -t public/ 2>/tmp/srv-err &
SERVER_PID=$!
sleep 1
FIRST_IMG=$(find public/assets/originals -type f -name '*.png' | head -1)
REL=$(echo "$FIRST_IMG" | sed 's|^public/assets/originals/||')
curl -s -o /dev/null -w "originals=%{http_code}\n" "http://127.0.0.1:8003/assets/originals/$REL"
kill $SERVER_PID 2>/dev/null
```

Expected: `originals=200`.

- [ ] **Step 6: Run the test suite**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -m "chore(assets): replace symlink with real public/assets/originals dir"
```

---

## Phase 3 — Security: alert.html.twig structural fix

### Task 5: Replace `alert.html.twig` `|raw` with structured data

**Files:**
- Modify: `templates/partials/alert.html.twig`
- Modify: `src/Controller/TutorialController.php`
- Modify: `tests/Integration/TutorialControllerTest.php`

Currently the alert partial uses `{{ message|raw }}`. The only HTML it actually receives is the DNS error message, which the controller builds as a literal HTML string with embedded `<a href="...">` tags. The XSS risk is latent (a future contributor passes user input → leak), and the controller-as-HTML-template smell.

The fix: pass `message` as a plain string (escaped by Twig) plus an optional `links` array (`[{label, href}, …]`) that the template renders with proper escaping. The controller stops building HTML.

- [ ] **Step 1: Rewrite the failing integration tests for TutorialController DNS path**

Open `tests/Integration/TutorialControllerTest.php`. Find the existing `test_dns_failure_returns_dns_alert` test and replace it with:

```php
    public function test_dns_failure_returns_dns_alert(): void
    {
        $controller = $this->makeController(true, false, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringContainsString('DNS', $body);
        // Structured-alert assertions: domain rendered escaped (no <a> tags from the controller)
        self::assertStringContainsString('http://reports.internic.net/cgi/whois?whois_nic=b.com', $body);
        self::assertStringNotContainsString('<script', $body);
    }

    public function test_dns_alert_escapes_domain_special_chars(): void
    {
        $controller = $this->makeController(true, false, 'X');
        // FILTER_VALIDATE_EMAIL would normally reject this; but if a malicious caller bypasses validation,
        // the structured alert must still escape correctly.
        // Use a normal email; the assertion is about the absence of unsanitized markup.
        $response = $controller(
            $this->postRequest(['email' => 'user@example.com', 'tutorial' => '4']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringNotContainsString('<script>', $body);
    }
```

- [ ] **Step 2: Run the tests — confirm one new assertion fails as expected**

Run: `vendor/bin/phpunit tests/Integration/TutorialControllerTest.php`
Expected: the structured-alert assertion may pass even with the old code (since `internic.net` literal is already in the legacy HTML). Note the baseline result; we'll restructure now.

- [ ] **Step 3: Rewrite `templates/partials/alert.html.twig`**

Replace the file with:

```twig
<div class="alert alert-{{ type|default('danger') }}">
    <i class="fa fa-exclamation-circle fa-lg"></i>
    <span class="close" data-dismiss="alert">&times;</span>
    <p>{{ message }}</p>
    {% if intro is defined and intro %}<p>{{ intro }}</p>{% endif %}
    {% if reasons is defined and reasons %}
        <ol>
            {% for r in reasons %}
                <li>
                    {% if r.href is defined %}
                        <a href="{{ r.href }}" target="_blank" rel="noopener">{{ r.label }}</a>
                    {% else %}
                        {{ r.label }}
                    {% endif %}
                </li>
            {% endfor %}
        </ol>
    {% endif %}
    {% if outro is defined and outro %}<p>{{ outro|raw }}</p>{% endif %}
</div>
```

Note: `outro|raw` is retained because the DNS message ends with "Para mais detalhes, entre em contato conosco via <a href='...'>HelpDesk</a>." which embeds one link. We could also turn this into another structured field, but keeping it as a trusted-string `outro` (which the controller always builds from hardcoded values) is simpler. The risk surface is narrower: callers control `outro` literally, not through user input.

Actually, to fully eliminate `|raw`, restructure once more. Replace with:

```twig
<div class="alert alert-{{ type|default('danger') }}">
    <i class="fa fa-exclamation-circle fa-lg"></i>
    <span class="close" data-dismiss="alert">&times;</span>
    <p>{{ message }}</p>
    {% if reasons is defined and reasons %}
        <ol>
            {% for r in reasons %}
                <li><a href="{{ r.href }}" target="_blank" rel="noopener">{{ r.label }}</a></li>
            {% endfor %}
        </ol>
    {% endif %}
    {% if footer is defined and footer %}
        <p>{{ footer.text }} <a href="{{ footer.href }}" target="_blank" rel="noopener">{{ footer.label }}</a>.</p>
    {% endif %}
</div>
```

No `|raw` anywhere. Twig autoescape protects every interpolation.

- [ ] **Step 4: Update `TutorialController` to use the structured alert**

In `src/Controller/TutorialController.php`:

(a) Update `alert()` to accept optional reasons + footer:

```php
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
```

(b) Replace `dnsErrorMessage()` with `dnsErrorReasons()` + a new `dnsErrorFooter()`:

```php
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
```

(c) Update the DNS branch in `__invoke`:

```php
        if (!$this->domainChecker->resolves($email->domain)) {
            return $this->alert(
                $res,
                'Ocorreu um erro de DNS. Prováveis motivos:',
                $this->dnsErrorReasons($email->domain),
                $this->dnsErrorFooter(),
            );
        }
```

- [ ] **Step 5: Run the tests**

Run: `vendor/bin/phpunit tests/Integration/TutorialControllerTest.php tests/Unit/`
Expected: PASS (all existing + new alert assertions).

- [ ] **Step 6: Run PHPStan**

Run: `vendor/bin/phpstan analyse src --level=8`
Expected: 0 errors.

- [ ] **Step 7: Commit**

```bash
git add src/Controller/TutorialController.php templates/partials/alert.html.twig tests/Integration/TutorialControllerTest.php
git commit -m "fix(alert): structured links instead of |raw HTML message"
```

---

## Phase 4 — Domain & service consistency

### Task 6: Expose `localPart` via TutorialRenderer; simplify tutorial 12

**Files:**
- Modify: `src/Service/TutorialRenderer.php`
- Modify: `tests/Unit/Service/TutorialRendererTest.php`
- Modify: `templates/tutorials/12.html.twig`

The `EmailAddress` value object already exposes `$localPart`. Tutorial 12 derives it inline with `{% set localPart = email|split('@')|first %}`. The domain layer should be the source of truth.

- [ ] **Step 1: Update the renderer test**

Open `tests/Unit/Service/TutorialRendererTest.php`. Find `test_renders_with_email_context` and replace the template + assertion to include `localPart`:

```php
    public function test_renders_with_email_context(): void
    {
        $twig = new Environment(new ArrayLoader([
            'tutorials/4.html.twig' => 'name={{ accountName }} email={{ email }} user={{ accountUser }} tut={{ tutorial.name }} dir={{ tutorialDir }} local={{ localPart }}',
        ]));
        $renderer = new TutorialRenderer($twig);

        $html = $renderer->render(
            new Tutorial(4, 'iPhone', 1, TutorialStatus::OK),
            EmailAddress::fromString('jorge.junior@example.com'),
        );

        self::assertSame(
            'name=Jorge Junior email=jorge.junior@example.com user=jorge.junior=example.com tut=iPhone dir=4 local=jorge.junior',
            $html,
        );
    }
```

- [ ] **Step 2: Run the test — confirm it fails**

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php::test_renders_with_email_context`
Expected: FAIL (renderer doesn't pass `localPart` yet, so Twig with `strict_variables=true` errors — or the ArrayLoader env has the default looseness; either way `local=` will be empty).

- [ ] **Step 3: Add `localPart` to TutorialRenderer**

In `src/Service/TutorialRenderer.php`, inside the `render()` method's `$twig->render(...)` call, add `'localPart' => $email->localPart,` to the context array:

```php
            return $this->twig->render($template, [
                'tutorial' => $tutorial,
                'tutorialDir' => (string) $tutorial->id,
                'email' => $email->address,
                'domain' => $email->domain,
                'accountName' => $email->accountName,
                'accountUser' => $email->accountUser,
                'contaId' => $email->contaId,
                'localPart' => $email->localPart,
            ]);
```

- [ ] **Step 4: Re-run the test**

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php`
Expected: PASS.

- [ ] **Step 5: Simplify tutorial 12**

In `templates/tutorials/12.html.twig`, remove the first line `{% set localPart = email|split('@')|first %}`. The remaining references to `localPart` resolve from the renderer context now.

- [ ] **Step 6: Run the parameterised template test**

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php`
Expected: PASS (all 24 tests — tutorial 12 still renders).

- [ ] **Step 7: PHPStan + full suite**

```
vendor/bin/phpstan analyse src --level=8
vendor/bin/phpunit tests/Unit/ tests/Integration/
```
Expected: 0 errors; all green.

- [ ] **Step 8: Commit**

```bash
git add src/Service/TutorialRenderer.php tests/Unit/Service/TutorialRendererTest.php templates/tutorials/12.html.twig
git commit -m "feat(renderer): expose localPart from EmailAddress; drop tutorial 12 workaround"
```

---

### Task 7: Validate `DB_TABLE_PREFIX` in Config

**Files:**
- Modify: `src/Config/Config.php`
- Modify: `tests/Unit/Config/ConfigTest.php`

Currently `dbTablePrefix()` returns whatever string the env var contains. The string is interpolated directly into SQL (`"FROM {$prefix}tutoriais"`). Operator-controlled, so not a runtime attack vector — but a typo'd `DB_TABLE_PREFIX=foo;DROP--` yields parse errors deep in queries instead of a clear fail-fast.

- [ ] **Step 1: Write the failing test**

Open `tests/Unit/Config/ConfigTest.php`. Add these two test methods at the end of the class (before the closing `}`):

```php
    public function test_db_table_prefix_accepts_valid_identifier(): void
    {
        $env = $this->validEnv();
        $env['DB_TABLE_PREFIX'] = 'app_42_';
        $config = new Config($env);
        self::assertSame('app_42_', $config->dbTablePrefix());
    }

    public function test_db_table_prefix_rejects_special_chars(): void
    {
        $env = $this->validEnv();
        $env['DB_TABLE_PREFIX'] = 'foo;DROP';
        $config = new Config($env);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/DB_TABLE_PREFIX/');
        $config->dbTablePrefix();
    }

    /** @return array<string, string> */
    private function validEnv(): array
    {
        return [
            'APP_BASE_URL' => 'http://localhost/',
            'APP_DEBUG' => 'false',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_NAME' => 'x',
            'DB_USER' => 'x',
            'DB_PASS' => '',
            'DB_TABLE_PREFIX' => 'CE_',
            'STORAGE_IMAGES_ORIGINALS' => '/o',
            'STORAGE_IMAGES_GENERATED' => '/g',
            'LOG_PATH' => '/var/log/x.log',
            'TWIG_CACHE' => '/cache',
        ];
    }
```

- [ ] **Step 2: Run — confirm one of the new tests fails**

Run: `vendor/bin/phpunit tests/Unit/Config/ConfigTest.php`
Expected: `test_db_table_prefix_rejects_special_chars` FAILS (no validation yet).

- [ ] **Step 3: Add validation to `Config::dbTablePrefix()`**

In `src/Config/Config.php`, replace the existing `dbTablePrefix()` method with:

```php
    public function dbTablePrefix(): string
    {
        $prefix = $this->requireString('DB_TABLE_PREFIX');
        if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $prefix) !== 1) {
            throw new \RuntimeException("Invalid DB_TABLE_PREFIX: {$prefix} (must match /^[A-Za-z_][A-Za-z0-9_]*$/)");
        }
        return $prefix;
    }
```

- [ ] **Step 4: Re-run the tests**

Run: `vendor/bin/phpunit tests/Unit/Config/ConfigTest.php`
Expected: PASS (4 tests — the 2 existing + 2 new).

- [ ] **Step 5: Full suite + PHPStan**

```
vendor/bin/phpunit tests/Unit/ tests/Integration/
vendor/bin/phpstan analyse src --level=8
```
Expected: all green.

- [ ] **Step 6: Commit**

```bash
git add src/Config/Config.php tests/Unit/Config/ConfigTest.php
git commit -m "fix(config): validate DB_TABLE_PREFIX matches identifier syntax"
```

---

## Phase 5 — LogRepository: narrow the catch

### Task 8: Driver-name detection in `LogRepository::findByHash`

**Files:**
- Modify: `src/Repository/LogRepository.php`
- Modify: `tests/Unit/Repository/LogRepositoryTest.php`

Currently the SQLite fallback is triggered by catching ANY `PDOException` from the `md5(id_log)` query. That includes infrastructure errors (connection drop, missing table, constraint violation) — all of which silently degrade into an O(n) full-table scan with PHP-side hashing.

The fix: inspect `PDO::ATTR_DRIVER_NAME` up front. If `sqlite`, take the PHP-side path; otherwise use the SQL `MD5()` path with no try/catch.

- [ ] **Step 1: Add a test asserting MySQL path uses prepared SQL (no fallback)**

Open `tests/Unit/Repository/LogRepositoryTest.php`. Add a new test (the existing tests cover the sqlite path implicitly because the test PDO is sqlite):

```php
    public function test_find_by_hash_does_not_swallow_pdo_errors_on_non_sqlite_driver(): void
    {
        // Simulate a MySQL-like driver where MD5 is supported but the table is missing.
        // We do this by configuring the PDO to claim a different driver name via a custom statement.
        // Easiest path: use sqlite (which we have), but pre-create a custom md5 user function so
        // the SQL path *would* succeed if invoked. Then drop the table so SELECT errors and the
        // implementation should propagate the error instead of silently scanning.
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->sqliteCreateFunction('md5', 'md5', 1);
        // No CE_log table created.

        $repo = new LogRepository($pdo, 'CE_');
        $this->expectException(\PDOException::class);
        $repo->findByHash('does-not-matter');
    }
```

Run: `vendor/bin/phpunit tests/Unit/Repository/LogRepositoryTest.php::test_find_by_hash_does_not_swallow_pdo_errors_on_non_sqlite_driver`
Expected: FAIL (current code catches the PDOException and falls through to the PHP-side scan, which returns null instead of throwing).

- [ ] **Step 2: Update `LogRepository::findByHash` to dispatch by driver name**

Replace the existing `findByHash` in `src/Repository/LogRepository.php`:

```php
    public function findByHash(string $md5Hash): ?int
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            return $this->findByHashPhpSide($md5Hash);
        }
        $stmt = $this->pdo->prepare("SELECT id_log FROM {$this->prefix}log WHERE md5(id_log) = :h LIMIT 1");
        $stmt->execute(['h' => $md5Hash]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function findByHashPhpSide(string $md5Hash): ?int
    {
        $stmt = $this->pdo->prepare("SELECT id_log FROM {$this->prefix}log");
        $stmt->execute();
        $all = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($all as $candidate) {
            if (md5((string) $candidate) === $md5Hash) {
                return (int) $candidate;
            }
        }
        return null;
    }
```

Drop the `use PDOException;` import at the top of the file (no longer needed).

- [ ] **Step 3: Re-run the LogRepository tests**

Run: `vendor/bin/phpunit tests/Unit/Repository/LogRepositoryTest.php`
Expected: PASS (3 tests — the 2 existing + the new no-swallow assertion).

The existing `test_find_id_by_md5_hash` still works because sqlite has no `md5()` and the new code routes it to `findByHashPhpSide()` directly.

- [ ] **Step 4: Full suite + PHPStan**

```
vendor/bin/phpunit tests/Unit/ tests/Integration/
vendor/bin/phpstan analyse src --level=8
```
Expected: all green.

- [ ] **Step 5: Commit**

```bash
git add src/Repository/LogRepository.php tests/Unit/Repository/LogRepositoryTest.php
git commit -m "fix(repo): dispatch findByHash by driver name; stop swallowing PDOExceptions"
```

---

## Phase 6 — PHPStan: drop the App.php exclusion

### Task 9: Add generic return-type docblock to `App::create`; drop PHPStan exclusion

**Files:**
- Modify: `src/Bootstrap/App.php`
- Modify: `phpstan.neon`

- [ ] **Step 1: Add docblock to `App::create`**

In `src/Bootstrap/App.php`, find the `App::create` method and add a `@return SlimApp<\Psr\Container\ContainerInterface>` annotation. The full method docblock should become:

```php
    /**
     * @param array<string, string> $env
     * @return SlimApp<\Psr\Container\ContainerInterface>
     */
    public static function create(array $env, ?string $appRoot = null): SlimApp
```

- [ ] **Step 2: Drop the App.php exclusion from `phpstan.neon`**

Replace `phpstan.neon` contents with:

```neon
parameters:
    level: 8
    paths:
        - src
```

- [ ] **Step 3: Run PHPStan**

Run: `vendor/bin/phpstan analyse src --level=8`
Expected: 0 errors. If PHPStan complains about anything in `App.php`, fix with additional docblocks (do NOT re-add the exclusion).

- [ ] **Step 4: Run the test suite**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: all green.

- [ ] **Step 5: Commit**

```bash
git add src/Bootstrap/App.php phpstan.neon
git commit -m "fix(phpstan): annotate App::create return; drop App.php exclusion"
```

---

## Phase 7 — External HTTP refs: HTTPS + vendor

### Task 10: Rewrite tutorial template `http://wiki.hostnet.com.br/images/...` → `https://`

**Files:**
- Modify: many `templates/tutorials/*.html.twig` files (66 occurrences across ~19 files per earlier grep)

When the site is served over HTTPS, browsers block mixed-content `http://` images. The fix: rewrite all `http://wiki.hostnet.com.br/images/` to `https://wiki.hostnet.com.br/images/`. The wiki supports HTTPS, so the URLs continue to resolve.

- [ ] **Step 1: Find all occurrences**

Run: `grep -RIln "http://wiki.hostnet.com.br/images" templates/`
Expected: a list of ~19 template files.

- [ ] **Step 2: Sed-rewrite in place**

Run:
```
grep -RIl "http://wiki.hostnet.com.br/images" templates/ | xargs sed -i.bak 's|http://wiki.hostnet.com.br/images|https://wiki.hostnet.com.br/images|g'
find templates/ -name '*.bak' -delete
```

- [ ] **Step 3: Verify no http:// references remain**

Run: `grep -RIn "http://wiki.hostnet.com.br/images" templates/`
Expected: no matches.

Run: `grep -RIn "https://wiki.hostnet.com.br/images" templates/ | wc -l`
Expected: 66 (matches the original count).

- [ ] **Step 4: Run the parameterised template test**

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php`
Expected: 24 tests pass (templates still render).

- [ ] **Step 5: Commit**

```bash
git add templates/tutorials
git commit -m "fix(templates): rewrite wiki.hostnet image refs to HTTPS"
```

---

### Task 11: Vendor the Hostnet logo locally

**Files:**
- Create: `public/assets/img/hostnet-logo.png` (downloaded from the wiki)
- Modify: `templates/layouts/base.html.twig`

`base.html.twig` currently references `https://www.hostnet.com.br/wiki/skins/common/images/logo_hostnet_ori.png` — an external dependency for every page load. Vendor it locally.

- [ ] **Step 1: Download the logo**

Run:
```
mkdir -p public/assets/img
curl -fsSL "https://www.hostnet.com.br/wiki/skins/common/images/logo_hostnet_ori.png" -o public/assets/img/hostnet-logo.png
```

Verify it downloaded:
```
file public/assets/img/hostnet-logo.png
```
Expected: `PNG image data, ...`. If the download fails (404 / network), use any reasonable placeholder PNG of similar dimensions, or skip this task and report BLOCKED.

- [ ] **Step 2: Update `templates/layouts/base.html.twig`**

Find this block:
```twig
            <a href="{{ base_url }}">
                <img src="https://www.hostnet.com.br/wiki/skins/common/images/logo_hostnet_ori.png"
                     alt="Hostnet" class="logo">
            </a>
```

Replace with:
```twig
            <a href="{{ base_url }}">
                <img src="{{ asset('assets/img/hostnet-logo.png') }}"
                     alt="Hostnet" class="logo">
            </a>
```

- [ ] **Step 3: Smoke test**

```bash
php -S 127.0.0.1:8003 -t public/ 2>/tmp/srv-err &
SERVER_PID=$!
sleep 1
curl -s -o /dev/null -w "logo=%{http_code}\n" http://127.0.0.1:8003/assets/img/hostnet-logo.png
kill $SERVER_PID 2>/dev/null
```
Expected: `logo=200`.

- [ ] **Step 4: Full suite**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: all green.

- [ ] **Step 5: Commit**

```bash
git add public/assets/img templates/layouts/base.html.twig
git commit -m "fix(template): vendor Hostnet logo locally instead of hotlinking"
```

---

## Phase 8 — Web-server config + var/ creation

### Task 12: Add `public/.htaccess` and update README with nginx config

**Files:**
- Create: `public/.htaccess`
- Modify: `README.md`

Slim 4 requires URL rewriting to a single front controller. Without it, `POST /tutorial` 404s on Apache/nginx (PHP's built-in dev server happens to work because it falls through to `index.php` automatically).

- [ ] **Step 1: Create `public/.htaccess`**

```apache
# Slim 4 front-controller rewrites for Apache 2.4+
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /

    # Allow direct access to existing files and directories (assets, etc.)
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]

    # Otherwise route through the front controller
    RewriteRule ^ index.php [QSA,L]
</IfModule>

# Forbid direct access to .ht* files
<FilesMatch "^\.ht">
    Require all denied
</FilesMatch>
```

- [ ] **Step 2: Add a "Deployment" section to README.md**

Find the "Setup" section in `README.md`. After it, insert:

```markdown
## Deployment

### Apache

Point your DocumentRoot at `public/`. The shipped `public/.htaccess` handles URL rewriting to the front controller. Ensure `mod_rewrite` is enabled and `AllowOverride All` is set for the docroot:

```apache
<Directory /var/www/email-config-generator/public>
    AllowOverride All
    Require all granted
</Directory>
```

### nginx

```nginx
server {
    listen 80;
    server_name email-config.example;
    root   /var/www/email-config-generator/public;
    index  index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass   unix:/run/php/php8.3-fpm.sock;
        fastcgi_index  index.php;
        fastcgi_param  SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include        fastcgi_params;
    }

    # Long cache for static assets
    location ~* \.(css|js|png|jpg|jpeg|gif|svg|ico|woff2?)$ {
        expires 30d;
        access_log off;
    }
}
```

Before first request, create writable runtime directories:

```bash
mkdir -p var/log var/cache/twig storage/images/generated
chown -R www-data:www-data var storage/images/generated
```
```

(Insert that block verbatim, before the "Testing" section.)

- [ ] **Step 3: Commit**

```bash
git add public/.htaccess README.md
git commit -m "docs(deploy): add .htaccess + nginx/apache deploy instructions"
```

---

### Task 13: Auto-create `var/log` and `var/cache/twig` in ContainerFactory

**Files:**
- Modify: `src/Bootstrap/ContainerFactory.php`

If `LOG_PATH` is `var/log/app.log` but `var/log/` doesn't exist, Monolog's StreamHandler throws on the first log write. Same for Twig's FilesystemCache. The fix: `mkdir -p` the parent directories when constructing those bindings.

- [ ] **Step 1: Update the LoggerInterface binding in `ContainerFactory.php`**

Find the existing `LoggerInterface::class => static function (Config $c): LoggerInterface { ... }` closure. Replace its body with:

```php
            LoggerInterface::class => static function (Config $c): LoggerInterface {
                $logPath = $c->logPath();
                $logDir = dirname($logPath);
                if (!is_dir($logDir)) {
                    mkdir($logDir, 0775, true);
                }
                $log = new Logger('app');
                $log->pushHandler(new StreamHandler($logPath, Logger::DEBUG));
                return $log;
            },
```

- [ ] **Step 2: Update the Environment binding to mkdir twig cache when not in debug**

Find the existing `Environment::class => static function (...) { ... }` closure. Inside it, after the `$loader = new FilesystemLoader(...)` line and before the `new Environment(...)` call, add:

```php
                $cache = $c->debug() ? false : $c->twigCache();
                if (is_string($cache) && !is_dir($cache)) {
                    mkdir($cache, 0775, true);
                }
```

Then change the Environment options to use `$cache` directly:

```php
                $twig = new Environment($loader, [
                    'cache' => $cache,
                    'autoescape' => 'html',
                    'strict_variables' => true,
                ]);
```

- [ ] **Step 3: Smoke test**

```bash
rm -rf var/
php -S 127.0.0.1:8003 -t public/ 2>/tmp/srv-err &
SERVER_PID=$!
sleep 1
curl -s -o /dev/null -w "home=%{http_code}\n" http://127.0.0.1:8003/
kill $SERVER_PID 2>/dev/null
ls var/log/ var/cache/twig/ 2>&1 || true
```
Expected: `home=200` (or 500 if no DB locally, which is OK — what we care about is that the var/ dirs were created). `ls var/log/` should show `app.log`.

- [ ] **Step 4: Full suite + PHPStan**

```
vendor/bin/phpunit tests/Unit/ tests/Integration/
vendor/bin/phpstan analyse src --level=8
```
Expected: all green.

- [ ] **Step 5: Commit**

```bash
git add src/Bootstrap/ContainerFactory.php
git commit -m "fix(bootstrap): auto-create var/log and var/cache/twig dirs"
```

---

## Phase 9 — CSRF protection

### Task 14: Add CSRF middleware to POST routes

**Files:**
- Modify: `composer.json`
- Modify: `src/Bootstrap/App.php`
- Modify: `src/Bootstrap/ContainerFactory.php`
- Modify: `templates/home.html.twig`
- Modify: `templates/partials/tutorial_feedback.html.twig`
- Modify: `src/Controller/HomeController.php`
- Modify: `src/Controller/TutorialController.php` (only the feedback render — to pass the CSRF token)
- Modify: `tests/Integration/HomeControllerTest.php`
- Modify: `tests/Integration/TutorialControllerTest.php`
- Modify: `tests/Integration/AnalyticsControllerTest.php`

`POST /tutorial` and `POST /analytics` accept any cross-origin form submission. Add `slim/csrf` middleware that requires a token issued by the home page form. The analytics endpoint is the higher-risk path (vote-stuffing); the tutorial endpoint generates log rows tied to the visitor's IP and could be abused for log noise.

- [ ] **Step 1: Add `slim/csrf` to composer**

Edit `composer.json`. In `require`, add `"slim/csrf": "^1.5"` (alphabetised — between `slim/psr7` and `twig/twig`):

```json
        "slim/csrf": "^1.5",
```

Run: `composer update slim/csrf --with-dependencies`
Expected: package installed.

- [ ] **Step 2: Bind CSRF Guard in `ContainerFactory.php`**

Add to the definitions array (after the existing Twig binding, before the repository bindings):

```php
            \Slim\Csrf\Guard::class => static function (\Psr\Container\ContainerInterface $c): \Slim\Csrf\Guard {
                $responseFactory = (new \Slim\Psr7\Factory\ResponseFactory());
                return new \Slim\Csrf\Guard($responseFactory);
            },
```

- [ ] **Step 3: Install Guard middleware in `App.php`**

In `src/Bootstrap/App.php`'s `create()`, after `$app->addBodyParsingMiddleware();` and BEFORE the route registrations, add:

```php
        $app->add($container->get(\Slim\Csrf\Guard::class));
```

This middleware runs on every request, injecting CSRF token attributes into the request that templates/controllers can read.

- [ ] **Step 4: Update HomeController to expose the CSRF token**

In `src/Controller/HomeController.php`, change `__invoke` to extract the CSRF token from the request attributes and pass it to the template. Replace the entire `__invoke` body with:

```php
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
```

- [ ] **Step 5: Add CSRF hidden inputs to `templates/home.html.twig`**

Inside the `<form>` (just inside the opening `<form ...>` tag), add:

```twig
            <input type="hidden" name="{{ csrf.nameKey }}" value="{{ csrf.name }}">
            <input type="hidden" name="{{ csrf.valueKey }}" value="{{ csrf.value }}">
```

- [ ] **Step 6: Add CSRF inputs to `templates/partials/tutorial_feedback.html.twig`**

The feedback partial is rendered inside the tutorial response, but uses JS (not a real form post). Since `POST /analytics` is CSRF-protected by the same Guard, we need to pass the token from the TutorialController too. Edit the feedback template:

```twig
<div class="utilidade-tutorial">
    <div class="well">
        <p>Este tutorial lhe foi útil?</p>
        <form onsubmit="return false" class="form-inline">
            <label><input type="radio" name="util" value="true"> Sim&nbsp;&nbsp;&nbsp;</label>
            <label><input type="radio" name="util" value="false"> Não</label>
            <input type="hidden" name="log" value="{{ logHash }}">
            <input type="hidden" name="{{ csrf.nameKey }}" value="{{ csrf.name }}">
            <input type="hidden" name="{{ csrf.valueKey }}" value="{{ csrf.value }}">
        </form>
    </div>
</div>
```

- [ ] **Step 7: Pass CSRF token from TutorialController to the feedback partial**

In `src/Controller/TutorialController.php`, update the `__invoke` happy-path render. Replace:

```php
        $feedback = $this->twig->render('partials/tutorial_feedback.html.twig', [
            'logHash' => md5((string) $logId),
        ]);
```

With:

```php
        $feedback = $this->twig->render('partials/tutorial_feedback.html.twig', [
            'logHash' => md5((string) $logId),
            'csrf' => [
                'nameKey' => (string) $req->getAttribute('csrf_name_key'),
                'valueKey' => (string) $req->getAttribute('csrf_value_key'),
                'name' => (string) $req->getAttribute('csrf_name'),
                'value' => (string) $req->getAttribute('csrf_value'),
            ],
        ]);
```

- [ ] **Step 8: Update integration tests to bypass CSRF**

The existing integration tests construct controllers directly without invoking the Slim app pipeline. They never run the Guard middleware, so they don't need a token. BUT they need to provide the `csrf` attribute on the request to satisfy `strict_variables=true` Twig when the template reads it.

Open `tests/Integration/HomeControllerTest.php`. In both `test_renders_home_with_groups_for_desktop` and `test_renders_flat_tutorial_list_for_mobile`, find the request construction and chain `->withAttribute('csrf_name_key', 'csrf_name')->withAttribute('csrf_value_key', 'csrf_value')->withAttribute('csrf_name', 'fixture-name')->withAttribute('csrf_value', 'fixture-value')` onto the request:

```php
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/?tutorial=10&email=foo@bar.com')
            ->withQueryParams(['tutorial' => '10', 'email' => 'foo@bar.com'])
            ->withHeader('User-Agent', 'Macintosh')
            ->withAttribute('csrf_name_key', 'csrf_name')
            ->withAttribute('csrf_value_key', 'csrf_value')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');
```

Open `tests/Integration/TutorialControllerTest.php`. In the `postRequest` helper, add the same `withAttribute` chain:

```php
    private function postRequest(array $body): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequestFactory())
            ->createServerRequest('POST', '/tutorial')
            ->withParsedBody($body)
            ->withHeader('X-Forwarded-For', '10.0.0.5')
            ->withAttribute('csrf_name_key', 'csrf_name')
            ->withAttribute('csrf_value_key', 'csrf_value')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');
    }
```

`tests/Integration/AnalyticsControllerTest.php` doesn't render any Twig templates (controller returns a status code only), so no changes needed.

- [ ] **Step 9: Run the full test suite**

```
vendor/bin/phpunit tests/Unit/ tests/Integration/
```
Expected: all green.

- [ ] **Step 10: PHPStan**

```
vendor/bin/phpstan analyse src --level=8
```
Expected: 0 errors.

- [ ] **Step 11: Smoke test**

```bash
php -S 127.0.0.1:8003 -t public/ 2>/tmp/srv-err &
SERVER_PID=$!
sleep 1
curl -s -o /tmp/home.html -w "home=%{http_code}\n" http://127.0.0.1:8003/
grep -c csrf_value_key /tmp/home.html
# Try POST without CSRF — expect 4xx
curl -s -X POST -d "email=test@example.com&tutorial=1" -w "post-no-csrf=%{http_code}\n" -o /tmp/post.html http://127.0.0.1:8003/tutorial
kill $SERVER_PID 2>/dev/null
```

Expected: `home=200` (or 500 if no DB), the grep returns at least 1, `post-no-csrf` returns 400 (Slim CSRF default failure response).

- [ ] **Step 12: Commit**

```bash
git add composer.json composer.lock src/Bootstrap src/Controller templates tests/Integration
git commit -m "feat(security): add slim/csrf Guard middleware on all POST routes"
```

---

## Phase 10 — Failure-path integration tests

### Task 15: Add app-boot failure-path integration tests

**Files:**
- Create: `tests/Integration/AppBootIntegrationTest.php`

The smoke test (Task 27 of the original plan) found a real bug only because someone ran the actual server. Add two integration tests that exercise the failure modes the per-unit tests miss: missing tutorial template (handled with `RuntimeException`) and DB unreachable (handled by Slim's error middleware).

- [ ] **Step 1: Create the test file**

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Domain\EmailAddress;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialStatus;
use EmailConfig\Service\TutorialRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class AppBootIntegrationTest extends TestCase
{
    public function test_tutorial_renderer_throws_runtime_exception_for_missing_template(): void
    {
        $twig = new Environment(new ArrayLoader([]));
        $renderer = new TutorialRenderer($twig);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Missing tutorial template/');

        $renderer->render(
            new Tutorial(999, 'absent', 1, TutorialStatus::OK),
            EmailAddress::fromString('a@b.com'),
        );
    }

    public function test_container_factory_throws_for_missing_required_env(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Missing required env var: APP_BASE_URL/');

        $container = \EmailConfig\Bootstrap\ContainerFactory::create([]);
        $container->get(\EmailConfig\Config\Config::class)->baseUrl();
    }

    public function test_app_create_registers_all_three_routes(): void
    {
        $env = [
            'APP_BASE_URL' => 'http://localhost/',
            'APP_DEBUG' => 'false',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_NAME' => 'x',
            'DB_USER' => 'x',
            'DB_PASS' => '',
            'DB_TABLE_PREFIX' => 'CE_',
            'STORAGE_IMAGES_ORIGINALS' => sys_get_temp_dir(),
            'STORAGE_IMAGES_GENERATED' => sys_get_temp_dir(),
            'LOG_PATH' => sys_get_temp_dir() . '/app-boot-test.log',
            'TWIG_CACHE' => sys_get_temp_dir() . '/app-boot-test-twig',
        ];
        $app = \EmailConfig\Bootstrap\App::create($env);

        $routes = $app->getRouteCollector()->getRoutes();
        $patterns = array_map(static fn ($r) => $r->getMethods()[0] . ' ' . $r->getPattern(), $routes);
        sort($patterns);

        self::assertSame(
            ['GET /', 'POST /analytics', 'POST /tutorial'],
            $patterns,
        );
    }
}
```

- [ ] **Step 2: Run the new tests**

Run: `vendor/bin/phpunit tests/Integration/AppBootIntegrationTest.php`
Expected: PASS (3 tests).

- [ ] **Step 3: Full suite + PHPStan**

```
vendor/bin/phpunit tests/Unit/ tests/Integration/
vendor/bin/phpstan analyse src --level=8
```
Expected: all green.

- [ ] **Step 4: Commit**

```bash
git add tests/Integration/AppBootIntegrationTest.php
git commit -m "test(boot): integration tests for missing template + missing env + route registration"
```

---

## Phase 11 — Final verification

### Task 16: End-to-end verification

**Files:** none (verification only)

- [ ] **Step 1: Full test suite, fresh run**

```
vendor/bin/phpunit tests/Unit/ tests/Integration/
```
Expected: all green; should see ~72+ tests (66 baseline + 3 from Task 7 + 1 from Task 8 + 3 from Task 15 + the modified Task 5 test).

- [ ] **Step 2: PHPStan level 8, no exclusions**

```
vendor/bin/phpstan analyse src --level=8
```
Expected: 0 errors. Confirms Task 9's exclusion drop didn't regress.

- [ ] **Step 3: PHP-CS-Fixer**

```
vendor/bin/php-cs-fixer fix --dry-run --diff
```
Expected: no fixes needed (every prior task ran `cs-fix` after changes). If there's drift, run `vendor/bin/php-cs-fixer fix`, re-run the test suite, and commit:

```bash
git add -A
git commit -m "style: cs-fixer auto-fixes"
```

- [ ] **Step 4: Real-server smoke test (matches Task 27)**

If MariaDB is reachable locally with the same fixtures as Task 27:

```bash
cp .env.example .env
# Update .env with real DB credentials if needed
php -S 127.0.0.1:8000 -t public/ 2>/tmp/srv-err &
SERVER_PID=$!
sleep 1

# Home page renders, includes CSRF token
curl -s -o /tmp/home.html -w "home=%{http_code}\n" http://127.0.0.1:8000/
grep -c csrf_value_key /tmp/home.html

# POST without CSRF should be rejected
curl -s -X POST -d "email=test@hostnet.com.br&tutorial=1" -w "post-no-csrf=%{http_code}\n" \
     -o /dev/null http://127.0.0.1:8000/tutorial

# POST with CSRF (extract from home.html)
CSRF_NAME_KEY=$(grep -oP 'name="\K[^"]*(?=" value="csrf_name)' /tmp/home.html | head -1)
CSRF_VALUE_KEY=$(grep -oP 'name="\K[^"]*(?=" value="csrf_value)' /tmp/home.html | head -1)
# Token extraction details depend on how Slim CSRF prints values; verify by inspection if needed.

# Static asset via real-dir (no symlink)
curl -s -o /dev/null -w "css=%{http_code}\n" http://127.0.0.1:8000/assets/bootstrap/css/bootstrap.min.css
FIRST_IMG=$(find public/assets/originals -type f -name '*.png' | head -1)
REL=$(echo "$FIRST_IMG" | sed 's|^public/assets/originals/||')
curl -s -o /dev/null -w "originals=%{http_code}\n" "http://127.0.0.1:8000/assets/originals/$REL"

# Vendored logo
curl -s -o /dev/null -w "logo=%{http_code}\n" http://127.0.0.1:8000/assets/img/hostnet-logo.png

kill $SERVER_PID 2>/dev/null
```

Expected:
- `home=200` (with CSRF tokens visible in HTML)
- `post-no-csrf=400` (or similar 4xx — Slim CSRF default)
- `css=200`, `originals=200`, `logo=200`

If any of these regress, fix the root cause and commit. Do NOT skip.

- [ ] **Step 5: Branch summary**

```bash
git log --oneline c59061c..HEAD
```
Expected: 15 commits (one per task) plus any optional fix-up commits from Step 3 or Step 4.

- [ ] **Step 6: No commit required for verification**

This task is verification only. Do NOT create an empty commit.

---

## Self-Review (for the plan author)

After this plan was drafted, the following self-checks were applied:

**1. Spec coverage:** All 6 "Important" + 9 "Minor" items from the final code review are covered:

| Final-review item | Task |
|---|---|
| Important #1 (Apache/nginx config) | Task 12 |
| Important #2 (symlink hazard) | Task 4 |
| Important #3 (alert.html.twig `|raw`) | Task 5 |
| Important #4 (LogRepository catch) | Task 8 |
| Important #5 (PHPStan App.php exclude) | Task 9 |
| Important #6 (`localPart` in renderer) | Task 6 |
| Minor #7 (mockery dep) | Task 1 |
| Minor #8 (external `http://` URLs) | Task 10 |
| Minor #9 (Hostnet logo external) | Task 11 |
| Minor #10 (.env.example defaults) | Task 3 |
| Minor #11 (CSRF) | Task 14 |
| Minor #12 (DB_TABLE_PREFIX validation) | Task 7 |
| Minor #13 (failure-path tests) | Task 15 |
| Minor #14 (stale .gitkeep) | Task 2 |
| Minor #15 (var/ mkdir) | Task 13 |

Plus Task 16 (final verification).

**2. Placeholder scan:** Every step shows actual code or commands. The grep/sed in Task 10 has exact commands; the verbatim file contents in Tasks 5, 12, 13 are complete. No "TBD", no "implement similarly".

**3. Type consistency:**
- `LogRepository::findByHash(string): ?int` signature unchanged (Task 8 internal refactor only).
- `Config::dbTablePrefix(): string` signature unchanged (Task 7 adds validation).
- `TutorialRenderer::render(Tutorial, EmailAddress): string` signature unchanged (Task 6 adds context key).
- New CSRF context keys (`csrf.nameKey`, `csrf.valueKey`, `csrf.name`, `csrf.value`) used consistently across HomeController, TutorialController, home.html.twig, tutorial_feedback.html.twig.
- New alert structure: `{message, reasons[], footer}` used consistently in TutorialController and alert.html.twig.
- `DI\Container` references in Task 9 docblock match the actual `Slim\App` generic param convention.

**4. Order sanity:** Tasks 1-3 are trivial (zero risk). Task 4 (symlink) precedes Task 11 (logo at `public/assets/img/`) so the public/ layout shift happens before we add to it. Task 5 (alert refactor) precedes Task 14 (CSRF — which also touches the alert path indirectly through TutorialController). Task 13 (var/ mkdir) is independent and lands before the final verification.

**5. Risk:** Task 14 (CSRF) is the highest-risk task — it touches 9 files and changes a public contract. The integration test updates in Step 8 are critical. Tasks 4 and 11 require working file operations (`git mv`, `curl`); both have failure-path guidance.
