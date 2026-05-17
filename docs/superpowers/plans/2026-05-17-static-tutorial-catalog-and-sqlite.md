# Static Tutorial Catalog + SQLite Driver Support Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Drop the `CE_tutoriais` and `CE_grupos` tables (and their PDO repositories) in favor of a typed static `TutorialCatalog` class keyed by slug. Rename all 22 templates + 21 originals directories from numeric IDs (`1`, `2`, …) to URL-friendly slugs (`blackberry`, `gmail-android`, …). Add SQLite driver support to the PDO factory so the now-2-table database (`CE_log`, `CE_analytics`) can run on a local SQLite file with zero DB-server dependencies.

**Architecture:** The templates are the source of truth for which tutorials exist. A new `EmailConfig\Catalog\TutorialCatalog` final class holds a typed const map (`slug => Tutorial`, `slug => TutorialGroup`) and exposes `all()`, `findBySlug()`, `groups()`, `tutorialsInGroup()` methods — replacing both `TutorialRepository` and `GroupRepository`. The `Tutorial` value object loses its int `$id`/`$status` properties and gains a string `$slug` and `$groupSlug` (the `TutorialStatus` enum is deleted entirely). The `LogRepository::record()` signature flips its `int $tutorialId` parameter to `string $tutorialSlug`, and `CE_log.tutorial` widens to `VARCHAR(64)` in MySQL or `TEXT` in SQLite. Finally, `Config::dbDriver()` selects between `mysql:` and `sqlite:` PDO DSNs, with `.env.example` defaulting to a local SQLite file so a fresh clone runs the full app via `composer install && cp .env.example .env && mkdir -p var && php -S 127.0.0.1:8000 -t public/`.

**Tech Stack:** PHP 8.2+, Slim 4, PHP-DI 7, Twig 3, PDO (mysql + sqlite), PHPUnit 10, PHPStan level 8, PHP-CS-Fixer.

---

## Reference: slug map (used across multiple tasks)

The full mapping of legacy integer id → slug → name → group. Derived from the first lines of each `templates/tutorials/N.html.twig`.

| Old ID | Slug | Name | Group |
|---|---|---|---|
| 1 | `blackberry` | BlackBerry | `mobile` |
| 2 | `gmail-android` | GMail (Android) | `mobile` |
| 3 | `incredimail` | IncrediMail | `desktop` |
| 4 | `iphone-imap` | iPhone (IMAP) | `mobile` |
| 5 | `iphone-pop3` | iPhone (POP3) | `mobile` |
| 6 | `mac-mail` | Mac Mail | `desktop` |
| 7 | `outlook-mac` | Outlook for Mac | `desktop` |
| 8 | `outlook-2003` | Outlook 2003 | `desktop` |
| 9 | `outlook-2007` | Outlook 2007 | `desktop` |
| 10 | `outlook-2010` | Outlook 2010 | `desktop` |
| 11 | `outlook-2013` | Outlook 2013 | `desktop` |
| 12 | `thunderbird-new-account` | Mozilla Thunderbird (Nova conta) | `desktop` |
| 13 | `thunderbird-config` | Mozilla Thunderbird (Configurar) | `desktop` |
| 14 | `outlook-express` | Outlook Express | `desktop` |
| 15 | `android-2-3` | Android 2.3 | `mobile` |
| 16 | `android-4-0` | Android 4.0 | `mobile` |
| 17 | `android-4-1` | Android 4.1 | `mobile` |
| 18 | `gmail-web-forwarding` | Gmail Web (encaminhamento) | `webmail` |
| 19 | `windows-8-mail` | Windows 8 Mail | `desktop` |
| 20 | `windows-live-mail` | Windows Live Mail | `desktop` |
| 21 | `windows-mail` | Windows Mail (Vista) | `desktop` |
| 22 | `windows-phone` | Windows Phone | `mobile` |

Groups:

| Slug | Name |
|---|---|
| `mobile` | Mobile |
| `desktop` | Desktop |
| `webmail` | Webmail |

---

## File Structure (changes summary)

| Path | Action | Why |
|---|---|---|
| `src/Domain/Tutorial.php` | Modify | `int $id` → `string $slug`; drop `TutorialStatus $status`; add `string $groupSlug` |
| `src/Domain/TutorialGroup.php` | Modify | `int $id` → `string $slug` |
| `src/Domain/TutorialStatus.php` | Delete | No longer needed — catalog only holds published tutorials |
| `src/Catalog/TutorialCatalog.php` | Create | Static map + lookup methods (replaces both repositories) |
| `src/Repository/TutorialRepository.php` | Delete | Replaced by catalog |
| `src/Repository/GroupRepository.php` | Delete | Replaced by catalog |
| `src/Repository/LogRepository.php` | Modify | `record(string, int, string)` → `record(string, string, string)` |
| `src/Service/TutorialRenderer.php` | Modify | Render `tutorials/{slug}.html.twig`; pass `tutorialDir = $slug` |
| `src/Controller/HomeController.php` | Modify | Inject `TutorialCatalog` instead of the two repos |
| `src/Controller/TutorialController.php` | Modify | Inject `TutorialCatalog` instead of `TutorialRepository`; lookup by slug |
| `src/Bootstrap/ContainerFactory.php` | Modify | Bind `TutorialCatalog`; drop repo bindings; branch PDO DSN by driver |
| `src/Config/Config.php` | Modify | Add `dbDriver()`, `dbPath()`; loosen `dbHost`/`dbPort`/`dbName` to be MySQL-only |
| `templates/home.html.twig` | Modify | `<option value="{{ t.slug }}">` |
| `templates/tutorials/{1..22}.html.twig` | Rename | → `<slug>.html.twig` |
| `public/assets/originals/{2..22}/` | Rename | → `public/assets/originals/<slug>/` |
| `database/schema.sql` | Modify | Drop `CE_tutoriais` + `CE_grupos`; `CE_log.tutorial` → `VARCHAR(64)` |
| `database/schema.sqlite.sql` | Create | SQLite equivalent of the slimmed schema |
| `.env.example` | Modify | Default to `DB_DRIVER=sqlite` + `DB_PATH=var/db.sqlite` |
| `README.md` | Modify | SQLite quick-start; remove repository/table mentions |
| `tests/Unit/Catalog/TutorialCatalogTest.php` | Create | Catalog lookup + group filter + invariants |
| `tests/Unit/Domain/TutorialTest.php` | Modify | Drop status; assert slug + groupSlug |
| `tests/Unit/Repository/TutorialRepositoryTest.php` | Delete | Repo gone |
| `tests/Unit/Repository/GroupRepositoryTest.php` | Delete | Repo gone |
| `tests/Unit/Repository/LogRepositoryTest.php` | Modify | Tutorial column is TEXT; `record()` takes string slug |
| `tests/Unit/Service/TutorialRendererTest.php` | Modify | Use slug; parameterised test iterates catalog |
| `tests/Integration/HomeControllerTest.php` | Modify | Mock catalog instead of repos |
| `tests/Integration/TutorialControllerTest.php` | Modify | Mock catalog; assert slug-based log record |
| `tests/Unit/Config/ConfigTest.php` | Modify | `dbDriver()` returns mysql/sqlite; rejects others |

---

## Task 1: Domain VO refactor (Tutorial, TutorialGroup, drop TutorialStatus)

**Files:**
- Modify: `src/Domain/Tutorial.php`
- Modify: `src/Domain/TutorialGroup.php`
- Delete: `src/Domain/TutorialStatus.php`
- Modify: `tests/Unit/Domain/TutorialTest.php`

- [ ] **Step 1: Update the failing test first**

Replace `tests/Unit/Domain/TutorialTest.php` with:

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Domain;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;
use PHPUnit\Framework\TestCase;

final class TutorialTest extends TestCase
{
    public function test_tutorial_holds_slug_name_and_group(): void
    {
        $t = new Tutorial('iphone-imap', 'iPhone (IMAP)', 'mobile');
        self::assertSame('iphone-imap', $t->slug);
        self::assertSame('iPhone (IMAP)', $t->name);
        self::assertSame('mobile', $t->groupSlug);
    }

    public function test_group_holds_slug_and_name(): void
    {
        $g = new TutorialGroup('mobile', 'Mobile');
        self::assertSame('mobile', $g->slug);
        self::assertSame('Mobile', $g->name);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Domain/TutorialTest.php`
Expected: FAIL — `Tutorial` constructor still takes 4 args (id, name, groupId, status).

- [ ] **Step 3: Rewrite `Tutorial`**

Replace `src/Domain/Tutorial.php` with:

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class Tutorial
{
    public function __construct(
        public string $slug,
        public string $name,
        public string $groupSlug,
    ) {
    }
}
```

- [ ] **Step 4: Rewrite `TutorialGroup`**

Replace `src/Domain/TutorialGroup.php` with:

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Domain;

final readonly class TutorialGroup
{
    public function __construct(
        public string $slug,
        public string $name,
    ) {
    }
}
```

- [ ] **Step 5: Delete `TutorialStatus`**

Run: `git rm src/Domain/TutorialStatus.php`

- [ ] **Step 6: Re-run the domain test**

Run: `vendor/bin/phpunit tests/Unit/Domain/TutorialTest.php`
Expected: PASS (2 tests, 5 assertions).

- [ ] **Step 7: Confirm other tests break as expected**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/ 2>&1 | grep -E "Tests:|FAILURES"`
Expected: many failures — TutorialRepositoryTest, TutorialRendererTest, AppBootIntegrationTest, HomeControllerTest, TutorialControllerTest all instantiate `Tutorial(int, ...)` or reference `TutorialStatus`. That's the next several tasks' job to fix.

- [ ] **Step 8: Commit**

```bash
git add src/Domain tests/Unit/Domain
git commit -m "refactor(domain): Tutorial+TutorialGroup keyed by slug; drop TutorialStatus enum"
```

---

## Task 2: Create `TutorialCatalog` with the static map

**Files:**
- Create: `src/Catalog/TutorialCatalog.php`
- Create: `tests/Unit/Catalog/TutorialCatalogTest.php`

The catalog holds two private const arrays (one for groups, one for tutorials) and exposes 4 read methods. Construction is parameter-less; the data is static.

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Catalog;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;
use PHPUnit\Framework\TestCase;

final class TutorialCatalogTest extends TestCase
{
    public function test_all_returns_22_tutorials(): void
    {
        $catalog = new TutorialCatalog();
        self::assertCount(22, $catalog->all());
    }

    public function test_groups_returns_three_groups_in_canonical_order(): void
    {
        $catalog = new TutorialCatalog();
        $slugs = array_map(static fn (TutorialGroup $g) => $g->slug, $catalog->groups());
        self::assertSame(['mobile', 'desktop', 'webmail'], $slugs);
    }

    public function test_find_by_slug_returns_tutorial(): void
    {
        $catalog = new TutorialCatalog();
        $t = $catalog->findBySlug('iphone-imap');
        self::assertInstanceOf(Tutorial::class, $t);
        self::assertSame('iPhone (IMAP)', $t->name);
        self::assertSame('mobile', $t->groupSlug);
    }

    public function test_find_by_slug_returns_null_when_missing(): void
    {
        $catalog = new TutorialCatalog();
        self::assertNull($catalog->findBySlug('not-a-real-slug'));
    }

    public function test_tutorials_in_group_filters_by_group_slug(): void
    {
        $catalog = new TutorialCatalog();
        $mobile = $catalog->tutorialsInGroup('mobile');
        $slugs = array_map(static fn (Tutorial $t) => $t->slug, $mobile);
        self::assertContains('blackberry', $slugs);
        self::assertContains('iphone-imap', $slugs);
        self::assertContains('android-4-1', $slugs);
        self::assertNotContains('outlook-2010', $slugs);
    }

    public function test_tutorials_in_group_returns_empty_for_unknown_group(): void
    {
        $catalog = new TutorialCatalog();
        self::assertSame([], $catalog->tutorialsInGroup('does-not-exist'));
    }

    public function test_every_tutorial_has_a_known_group(): void
    {
        $catalog = new TutorialCatalog();
        $groupSlugs = array_map(static fn (TutorialGroup $g) => $g->slug, $catalog->groups());
        foreach ($catalog->all() as $tutorial) {
            self::assertContains(
                $tutorial->groupSlug,
                $groupSlugs,
                "Tutorial '{$tutorial->slug}' references unknown group '{$tutorial->groupSlug}'",
            );
        }
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Catalog/TutorialCatalogTest.php`
Expected: FAIL — class `EmailConfig\Catalog\TutorialCatalog` not found.

- [ ] **Step 3: Implement `TutorialCatalog`**

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Catalog;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;

final class TutorialCatalog
{
    /** @var list<array{slug: string, name: string}> */
    private const GROUPS = [
        ['slug' => 'mobile', 'name' => 'Mobile'],
        ['slug' => 'desktop', 'name' => 'Desktop'],
        ['slug' => 'webmail', 'name' => 'Webmail'],
    ];

    /** @var list<array{slug: string, name: string, groupSlug: string}> */
    private const TUTORIALS = [
        ['slug' => 'blackberry',              'name' => 'BlackBerry',                              'groupSlug' => 'mobile'],
        ['slug' => 'gmail-android',           'name' => 'GMail (Android)',                         'groupSlug' => 'mobile'],
        ['slug' => 'incredimail',             'name' => 'IncrediMail',                             'groupSlug' => 'desktop'],
        ['slug' => 'iphone-imap',             'name' => 'iPhone (IMAP)',                           'groupSlug' => 'mobile'],
        ['slug' => 'iphone-pop3',             'name' => 'iPhone (POP3)',                           'groupSlug' => 'mobile'],
        ['slug' => 'mac-mail',                'name' => 'Mac Mail',                                'groupSlug' => 'desktop'],
        ['slug' => 'outlook-mac',             'name' => 'Outlook for Mac',                         'groupSlug' => 'desktop'],
        ['slug' => 'outlook-2003',            'name' => 'Outlook 2003',                            'groupSlug' => 'desktop'],
        ['slug' => 'outlook-2007',            'name' => 'Outlook 2007',                            'groupSlug' => 'desktop'],
        ['slug' => 'outlook-2010',            'name' => 'Outlook 2010',                            'groupSlug' => 'desktop'],
        ['slug' => 'outlook-2013',            'name' => 'Outlook 2013',                            'groupSlug' => 'desktop'],
        ['slug' => 'thunderbird-new-account', 'name' => 'Mozilla Thunderbird (Nova conta)',        'groupSlug' => 'desktop'],
        ['slug' => 'thunderbird-config',      'name' => 'Mozilla Thunderbird (Configurar)',        'groupSlug' => 'desktop'],
        ['slug' => 'outlook-express',         'name' => 'Outlook Express',                         'groupSlug' => 'desktop'],
        ['slug' => 'android-2-3',             'name' => 'Android 2.3',                             'groupSlug' => 'mobile'],
        ['slug' => 'android-4-0',             'name' => 'Android 4.0',                             'groupSlug' => 'mobile'],
        ['slug' => 'android-4-1',             'name' => 'Android 4.1',                             'groupSlug' => 'mobile'],
        ['slug' => 'gmail-web-forwarding',    'name' => 'Gmail Web (encaminhamento)',              'groupSlug' => 'webmail'],
        ['slug' => 'windows-8-mail',          'name' => 'Windows 8 Mail',                          'groupSlug' => 'desktop'],
        ['slug' => 'windows-live-mail',       'name' => 'Windows Live Mail',                       'groupSlug' => 'desktop'],
        ['slug' => 'windows-mail',            'name' => 'Windows Mail (Vista)',                    'groupSlug' => 'desktop'],
        ['slug' => 'windows-phone',           'name' => 'Windows Phone',                           'groupSlug' => 'mobile'],
    ];

    /** @return list<Tutorial> */
    public function all(): array
    {
        return array_map(
            static fn (array $row) => new Tutorial($row['slug'], $row['name'], $row['groupSlug']),
            self::TUTORIALS,
        );
    }

    public function findBySlug(string $slug): ?Tutorial
    {
        foreach (self::TUTORIALS as $row) {
            if ($row['slug'] === $slug) {
                return new Tutorial($row['slug'], $row['name'], $row['groupSlug']);
            }
        }
        return null;
    }

    /** @return list<TutorialGroup> */
    public function groups(): array
    {
        return array_map(
            static fn (array $row) => new TutorialGroup($row['slug'], $row['name']),
            self::GROUPS,
        );
    }

    /** @return list<Tutorial> */
    public function tutorialsInGroup(string $groupSlug): array
    {
        $result = [];
        foreach (self::TUTORIALS as $row) {
            if ($row['groupSlug'] === $groupSlug) {
                $result[] = new Tutorial($row['slug'], $row['name'], $row['groupSlug']);
            }
        }
        return $result;
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Catalog/TutorialCatalogTest.php`
Expected: PASS (7 tests, ~30 assertions).

- [ ] **Step 5: Run PHPStan**

Run: `vendor/bin/phpstan analyse src --level=8`
Expected: 0 errors. (The const arrays should pass the `list<array{...}>` shape check thanks to the docblocks.)

- [ ] **Step 6: Commit**

```bash
git add src/Catalog tests/Unit/Catalog
git commit -m "feat(catalog): static TutorialCatalog with 22 tutorials in 3 groups"
```

---

## Task 3: Rename templates + originals; update `TutorialRenderer`; update parameterised test (atomic)

**Files:**
- Modify: `src/Service/TutorialRenderer.php`
- Modify: `tests/Unit/Service/TutorialRendererTest.php`
- Rename: `templates/tutorials/{1..22}.html.twig` → `templates/tutorials/<slug>.html.twig`
- Rename: `public/assets/originals/{2..22}/` → `public/assets/originals/<slug>/`

These changes must land atomically: any partial state breaks the renderer's parameterised real-template test.

- [ ] **Step 1: Update `TutorialRenderer` to use `slug`**

Edit `src/Service/TutorialRenderer.php`. Replace the `render()` method body:

```php
    public function render(Tutorial $tutorial, EmailAddress $email): string
    {
        $template = "tutorials/{$tutorial->slug}.html.twig";
        try {
            return $this->twig->render($template, [
                'tutorial' => $tutorial,
                'tutorialDir' => $tutorial->slug,
                'email' => $email->address,
                'domain' => $email->domain,
                'accountName' => $email->accountName,
                'accountUser' => $email->accountUser,
                'contaId' => $email->contaId,
                'localPart' => $email->localPart,
            ]);
        } catch (LoaderError $e) {
            throw new \RuntimeException("Missing tutorial template: {$template}", previous: $e);
        }
    }
```

Two changes: `{$tutorial->id}` → `{$tutorial->slug}` and `(string) $tutorial->id` → `$tutorial->slug`.

- [ ] **Step 2: Rewrite the renderer test**

Replace `tests/Unit/Service/TutorialRendererTest.php` with:

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Unit\Service;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Domain\EmailAddress;
use EmailConfig\Domain\Tutorial;
use EmailConfig\Service\TutorialRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TutorialRendererTest extends TestCase
{
    public function test_renders_with_email_context(): void
    {
        $twig = new Environment(new ArrayLoader([
            'tutorials/iphone-imap.html.twig' => 'name={{ accountName }} email={{ email }} user={{ accountUser }} tut={{ tutorial.name }} dir={{ tutorialDir }} local={{ localPart }}',
        ]));
        $renderer = new TutorialRenderer($twig);

        $html = $renderer->render(
            new Tutorial('iphone-imap', 'iPhone (IMAP)', 'mobile'),
            EmailAddress::fromString('jorge.junior@example.com'),
        );

        self::assertSame(
            'name=Jorge Junior email=jorge.junior@example.com user=jorge.junior=example.com tut=iPhone (IMAP) dir=iphone-imap local=jorge.junior',
            $html,
        );
    }

    public function test_missing_template_throws(): void
    {
        $twig = new Environment(new ArrayLoader([]));
        $renderer = new TutorialRenderer($twig);
        $this->expectException(\RuntimeException::class);
        $renderer->render(
            new Tutorial('nope', 'absent', 'mobile'),
            EmailAddress::fromString('a@b.com'),
        );
    }

    /** @dataProvider tutorialSlugProvider */
    public function test_renders_real_template(string $slug, string $name, string $groupSlug): void
    {
        $svc = $this->createMock(\EmailConfig\Service\ImageOverlayService::class);
        $svc->method('render')->willReturn('data:image/png;base64,FAKE');

        $twig = new Environment(new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../../templates'));
        $twig->addExtension(new \EmailConfig\Twig\OverlayExtension(
            $svc,
            'http://localhost/originals/',
            'http://localhost/',
        ));

        $renderer = new TutorialRenderer($twig);
        $html = $renderer->render(
            new Tutorial($slug, $name, $groupSlug),
            EmailAddress::fromString('jorge@example.com'),
        );
        self::assertNotSame('', $html);
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    public static function tutorialSlugProvider(): array
    {
        $catalog = new TutorialCatalog();
        return array_map(
            static fn (Tutorial $t) => [$t->slug, $t->name, $t->groupSlug],
            $catalog->all(),
        );
    }
}
```

- [ ] **Step 3: Rename all 22 templates**

Run from the project root:

```bash
git mv templates/tutorials/1.html.twig  templates/tutorials/blackberry.html.twig
git mv templates/tutorials/2.html.twig  templates/tutorials/gmail-android.html.twig
git mv templates/tutorials/3.html.twig  templates/tutorials/incredimail.html.twig
git mv templates/tutorials/4.html.twig  templates/tutorials/iphone-imap.html.twig
git mv templates/tutorials/5.html.twig  templates/tutorials/iphone-pop3.html.twig
git mv templates/tutorials/6.html.twig  templates/tutorials/mac-mail.html.twig
git mv templates/tutorials/7.html.twig  templates/tutorials/outlook-mac.html.twig
git mv templates/tutorials/8.html.twig  templates/tutorials/outlook-2003.html.twig
git mv templates/tutorials/9.html.twig  templates/tutorials/outlook-2007.html.twig
git mv templates/tutorials/10.html.twig templates/tutorials/outlook-2010.html.twig
git mv templates/tutorials/11.html.twig templates/tutorials/outlook-2013.html.twig
git mv templates/tutorials/12.html.twig templates/tutorials/thunderbird-new-account.html.twig
git mv templates/tutorials/13.html.twig templates/tutorials/thunderbird-config.html.twig
git mv templates/tutorials/14.html.twig templates/tutorials/outlook-express.html.twig
git mv templates/tutorials/15.html.twig templates/tutorials/android-2-3.html.twig
git mv templates/tutorials/16.html.twig templates/tutorials/android-4-0.html.twig
git mv templates/tutorials/17.html.twig templates/tutorials/android-4-1.html.twig
git mv templates/tutorials/18.html.twig templates/tutorials/gmail-web-forwarding.html.twig
git mv templates/tutorials/19.html.twig templates/tutorials/windows-8-mail.html.twig
git mv templates/tutorials/20.html.twig templates/tutorials/windows-live-mail.html.twig
git mv templates/tutorials/21.html.twig templates/tutorials/windows-mail.html.twig
git mv templates/tutorials/22.html.twig templates/tutorials/windows-phone.html.twig
```

- [ ] **Step 4: Rename all originals directories**

(Note: `public/assets/originals/1/` does NOT exist — tutorial 1 is text-only.)

```bash
git mv public/assets/originals/2  public/assets/originals/gmail-android
git mv public/assets/originals/3  public/assets/originals/incredimail
git mv public/assets/originals/4  public/assets/originals/iphone-imap
git mv public/assets/originals/5  public/assets/originals/iphone-pop3
git mv public/assets/originals/6  public/assets/originals/mac-mail
git mv public/assets/originals/7  public/assets/originals/outlook-mac
git mv public/assets/originals/8  public/assets/originals/outlook-2003
git mv public/assets/originals/9  public/assets/originals/outlook-2007
git mv public/assets/originals/10 public/assets/originals/outlook-2010
git mv public/assets/originals/11 public/assets/originals/outlook-2013
git mv public/assets/originals/12 public/assets/originals/thunderbird-new-account
git mv public/assets/originals/13 public/assets/originals/thunderbird-config
git mv public/assets/originals/14 public/assets/originals/outlook-express
git mv public/assets/originals/15 public/assets/originals/android-2-3
git mv public/assets/originals/16 public/assets/originals/android-4-0
git mv public/assets/originals/17 public/assets/originals/android-4-1
git mv public/assets/originals/18 public/assets/originals/gmail-web-forwarding
git mv public/assets/originals/19 public/assets/originals/windows-8-mail
git mv public/assets/originals/20 public/assets/originals/windows-live-mail
git mv public/assets/originals/21 public/assets/originals/windows-mail
git mv public/assets/originals/22 public/assets/originals/windows-phone
```

- [ ] **Step 5: Run the renderer test**

Run: `vendor/bin/phpunit tests/Unit/Service/TutorialRendererTest.php`
Expected: PASS (24 tests: 2 unit + 22 from the catalog data provider).

- [ ] **Step 6: Commit**

```bash
git add src/Service/TutorialRenderer.php tests/Unit/Service/TutorialRendererTest.php templates/tutorials public/assets/originals
git commit -m "refactor(tutorials): rename templates+originals by slug; renderer uses Tutorial.slug"
```

---

## Task 4: Update `HomeController` to use `TutorialCatalog`

**Files:**
- Modify: `src/Controller/HomeController.php`
- Modify: `tests/Integration/HomeControllerTest.php`

- [ ] **Step 1: Rewrite the HomeController test**

Replace `tests/Integration/HomeControllerTest.php` with:

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Controller\HomeController;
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
        $catalog = new TutorialCatalog();
        $detector = $this->createMock(MobileDetector::class);
        $detector->method('isMobile')->willReturn(false);

        $twig = new Environment(new ArrayLoader([
            'home.html.twig' => 'groups={{ groups|length }} hasIphone={{ "iphone-imap" in tutorialsByGroup["mobile"]|map(t => t.slug) ? "yes" : "no" }} email={{ selectedEmail }} selected={{ selectedTutorialSlug }}',
        ]));

        $controller = new HomeController($catalog, $detector, $twig, 'http://localhost');
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/?tutorial=iphone-imap&email=foo@bar.com')
            ->withQueryParams(['tutorial' => 'iphone-imap', 'email' => 'foo@bar.com'])
            ->withHeader('User-Agent', 'Macintosh')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');

        $response = $controller(
            $request,
            (new ResponseFactory())->createResponse(),
        );

        $body = (string) $response->getBody();
        self::assertStringContainsString('groups=3', $body);
        self::assertStringContainsString('hasIphone=yes', $body);
        self::assertStringContainsString('email=foo@bar.com', $body);
        self::assertStringContainsString('selected=iphone-imap', $body);
    }

    public function test_renders_flat_tutorial_list_for_mobile(): void
    {
        $catalog = new TutorialCatalog();
        $detector = $this->createMock(MobileDetector::class);
        $detector->method('isMobile')->willReturn(true);

        $twig = new Environment(new ArrayLoader([
            'home.html.twig' => 'mobile={{ isMobile ? "yes" : "no" }} count={{ tutorials|length }} hasBlackberry={{ "blackberry" in tutorials|map(t => t.slug) ? "yes" : "no" }}',
        ]));

        $controller = new HomeController($catalog, $detector, $twig, 'http://localhost');
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/')
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) Mobile/15E148')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');

        $response = $controller($request, (new ResponseFactory())->createResponse());

        $body = (string) $response->getBody();
        self::assertStringContainsString('mobile=yes', $body);
        self::assertStringContainsString('count=22', $body);
        self::assertStringContainsString('hasBlackberry=yes', $body);
    }
}
```

- [ ] **Step 2: Rewrite `HomeController`**

Replace `src/Controller/HomeController.php` with:

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Controller;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Service\MobileDetector;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class HomeController
{
    public function __construct(
        private readonly TutorialCatalog $catalog,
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

        $groups = $this->catalog->groups();
        $tutorialsByGroup = [];
        foreach ($groups as $g) {
            $tutorialsByGroup[$g->slug] = $this->catalog->tutorialsInGroup($g->slug);
        }

        $html = $this->twig->render('home.html.twig', [
            'base_url' => rtrim($this->baseUrl, '/'),
            'isMobile' => $isMobile,
            'groups' => $groups,
            'tutorialsByGroup' => $tutorialsByGroup,
            'tutorials' => $isMobile ? $this->catalog->all() : [],
            'selectedTutorialSlug' => (string) ($query['tutorial'] ?? ''),
            'selectedEmail' => (string) ($query['email'] ?? ''),
            'csrf' => [
                'name' => (string) $req->getAttribute('csrf_name'),
                'value' => (string) $req->getAttribute('csrf_value'),
            ],
        ]);
        $res->getBody()->write($html);
        return $res->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
```

Key changes: 4 constructor args instead of 5 (catalog replaces both repos); `selectedTutorialId` (int|null) → `selectedTutorialSlug` (string, '' when absent); `tutorialsByGroup` keyed by group slug (string) not group id (int).

- [ ] **Step 3: Run the integration test**

Run: `vendor/bin/phpunit tests/Integration/HomeControllerTest.php`
Expected: PASS (2 tests).

- [ ] **Step 4: Commit**

```bash
git add src/Controller/HomeController.php tests/Integration/HomeControllerTest.php
git commit -m "refactor(controller): HomeController consumes TutorialCatalog"
```

---

## Task 5: Update `TutorialController` to use `TutorialCatalog`

**Files:**
- Modify: `src/Controller/TutorialController.php`
- Modify: `tests/Integration/TutorialControllerTest.php`

- [ ] **Step 1: Rewrite the TutorialController test**

Replace `tests/Integration/TutorialControllerTest.php` with:

```php
<?php

declare(strict_types=1);

namespace EmailConfig\Tests\Integration;

use EmailConfig\Catalog\TutorialCatalog;
use EmailConfig\Controller\TutorialController;
use EmailConfig\Repository\LogRepository;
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
        $controller = $this->makeController(domainResolves: true, renderHtml: 'TUTORIAL_HTML');
        $response = $controller(
            $this->postRequest(['email' => 'not-an-email', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('E-mail inv', (string) $response->getBody());
    }

    public function test_missing_tutorial_returns_alert(): void
    {
        $controller = $this->makeController(true, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('Favor selecionar um tutorial', (string) $response->getBody());
    }

    public function test_unknown_tutorial_returns_alert(): void
    {
        $controller = $this->makeController(true, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => 'not-a-real-slug']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('Tutorial inexistente', (string) $response->getBody());
    }

    public function test_dns_failure_returns_dns_alert(): void
    {
        $controller = $this->makeController(false, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringContainsString('DNS', $body);
        self::assertStringContainsString('https://reports.internic.net/cgi/whois?whois_nic=b.com', $body);
        self::assertStringNotContainsString('<script', $body);
    }

    public function test_dns_alert_body_contains_no_script_tags(): void
    {
        $controller = $this->makeController(false, 'X');
        $response = $controller(
            $this->postRequest(['email' => 'user@example.com', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringNotContainsString('<script>', (string) $response->getBody());
    }

    public function test_success_renders_tutorial_and_feedback(): void
    {
        $controller = $this->makeController(true, 'TUTORIAL_BODY');
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        $body = (string) $response->getBody();
        self::assertStringContainsString('TUTORIAL_BODY', $body);
        self::assertStringContainsString('logHash=', $body);
    }

    public function test_success_logs_with_tutorial_slug(): void
    {
        $catalog = new TutorialCatalog();

        $domain = $this->createMock(DomainChecker::class);
        $domain->method('resolves')->willReturn(true);

        $renderer = $this->createMock(TutorialRenderer::class);
        $renderer->method('render')->willReturn('OK');

        $logs = $this->createMock(LogRepository::class);
        $logs->expects(self::once())
            ->method('record')
            ->with('a@b.com', 'iphone-imap', '10.0.0.5')
            ->willReturn(42);

        $twig = new Environment(new ArrayLoader([
            'partials/alert.html.twig' => '',
            'partials/tutorial_feedback.html.twig' => 'logHash={{ logHash }}',
        ]));

        $controller = new TutorialController($catalog, $renderer, $domain, $logs, $twig);
        $response = $controller(
            $this->postRequest(['email' => 'a@b.com', 'tutorial' => 'iphone-imap']),
            (new ResponseFactory())->createResponse(),
        );
        self::assertStringContainsString('logHash=', (string) $response->getBody());
    }

    private function postRequest(array $body): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequestFactory())
            ->createServerRequest('POST', '/tutorial')
            ->withParsedBody($body)
            ->withHeader('X-Forwarded-For', '10.0.0.5')
            ->withAttribute('csrf_name', 'fixture-name')
            ->withAttribute('csrf_value', 'fixture-value');
    }

    private function makeController(bool $domainResolves, string $renderHtml): TutorialController
    {
        $catalog = new TutorialCatalog();

        $domain = $this->createMock(DomainChecker::class);
        $domain->method('resolves')->willReturn($domainResolves);

        $renderer = $this->createMock(TutorialRenderer::class);
        $renderer->method('render')->willReturn($renderHtml);

        $logs = $this->createMock(LogRepository::class);
        $logs->method('record')->willReturn(42);

        // The alert stub mirrors the field set of templates/partials/alert.html.twig.
        // Update both files together if alert grows a new field.
        $twig = new Environment(new ArrayLoader([
            'partials/alert.html.twig' => '{{ message }}{% if reasons %}{% for r in reasons %}{{ r.href }} {{ r.label }} {% endfor %}{% endif %}{% if footer %}{{ footer.text }} {{ footer.href }} {{ footer.label }}{% endif %}',
            'partials/tutorial_feedback.html.twig' => 'logHash={{ logHash }}',
        ]));

        return new TutorialController($catalog, $renderer, $domain, $logs, $twig);
    }
}
```

- [ ] **Step 2: Rewrite `TutorialController`**

Replace `src/Controller/TutorialController.php` with:

```php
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
```

Key changes:
- Constructor: `TutorialRepository $tutorials` → `TutorialCatalog $catalog`
- The old `exists()` + `find()` two-step is replaced by a single `findBySlug()` call (the catalog is in-memory; no perf concern)
- `(int) $rawTut` integer cast is gone; the slug is just a string
- `$this->logs->record($email->address, $tutorial->id, $ip)` → `$this->logs->record($email->address, $tutorial->slug, $ip)` (the `LogRepository::record()` signature changes in Task 8 — this won't typecheck cleanly until then; tests will pass after Task 8)

- [ ] **Step 3: Run the controller test**

Run: `vendor/bin/phpunit tests/Integration/TutorialControllerTest.php`
Expected: PASS for the 7 tests EXCEPT `test_success_logs_with_tutorial_slug`, which will fail because `LogRepository::record()` still expects `int` as the 2nd arg (PHPUnit's mock signature check rejects the string). That gets resolved in Task 8.

If you want a fully-green commit before Task 8, mark `test_success_logs_with_tutorial_slug` as skipped:

```php
        $this->markTestSkipped('Awaiting LogRepository::record() signature update in Task 8');
```

Add as the first line of `test_success_logs_with_tutorial_slug`. Remove the skip in Task 8.

- [ ] **Step 4: Run the full suite**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: all green except the two existing repo tests (TutorialRepositoryTest, GroupRepositoryTest) which will fail because they reference `new Tutorial(int, ...)` and `new TutorialGroup(int, ...)`. Those tests are deleted in Task 7. The container test will also fail because the bindings still reference dropped types — Task 7 fixes that too.

If you need green now to commit cleanly, temporarily mark the 3 affected test files with `@group skip-during-refactor` and use `--exclude-group=skip-during-refactor`, OR rely on Task 7 landing immediately after.

- [ ] **Step 5: Commit**

```bash
git add src/Controller/TutorialController.php tests/Integration/TutorialControllerTest.php
git commit -m "refactor(controller): TutorialController consumes TutorialCatalog; lookup by slug"
```

---

## Task 6: Update `home.html.twig` — option values become slugs

**Files:**
- Modify: `templates/home.html.twig`

The mobile branch uses `t.id` and the desktop branch uses `tutorialsByGroup[group.id]` + `t.id`. Both need to use slug.

- [ ] **Step 1: Read the current state of the template**

Run: `cat templates/home.html.twig`
Note the lines that reference `t.id`, `group.id`, and `selectedTutorialId`.

- [ ] **Step 2: Rewrite the relevant block**

In `templates/home.html.twig`, find the `<select id="tutorialSelector" ...>` block and replace it with:

```twig
                        <select id="tutorialSelector" name="tutorial" class="form-control select2">
                            <option></option>
                            {% if isMobile %}
                                {% for t in tutorials %}
                                    <option value="{{ t.slug }}" {{ t.slug == selectedTutorialSlug ? 'selected' }}>{{ t.name }}</option>
                                {% endfor %}
                            {% else %}
                                {% for group in groups %}
                                    <optgroup label="{{ group.name }}">
                                        {% for t in tutorialsByGroup[group.slug] ?? [] %}
                                            <option value="{{ t.slug }}" {{ t.slug == selectedTutorialSlug ? 'selected' }}>{{ t.name }}</option>
                                        {% endfor %}
                                    </optgroup>
                                {% endfor %}
                            {% endif %}
                        </select>
```

Changes from the previous version:
- `t.id` → `t.slug` (twice)
- `tutorialsByGroup[group.id]` → `tutorialsByGroup[group.slug]`
- `selectedTutorialId` → `selectedTutorialSlug`

- [ ] **Step 3: Confirm tests still pass**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: same state as Task 5 (still failing on dropped-repo tests; that's Task 7).

- [ ] **Step 4: Commit**

```bash
git add templates/home.html.twig
git commit -m "refactor(template): home.html.twig uses tutorial.slug for option values"
```

---

## Task 7: Delete `TutorialRepository`, `GroupRepository`, their tests, container bindings

**Files:**
- Delete: `src/Repository/TutorialRepository.php`
- Delete: `src/Repository/GroupRepository.php`
- Delete: `tests/Unit/Repository/TutorialRepositoryTest.php`
- Delete: `tests/Unit/Repository/GroupRepositoryTest.php`
- Modify: `src/Bootstrap/ContainerFactory.php`
- Modify: `tests/Unit/Bootstrap/ContainerFactoryTest.php`

- [ ] **Step 1: Delete the two repository classes**

```bash
git rm src/Repository/TutorialRepository.php
git rm src/Repository/GroupRepository.php
git rm tests/Unit/Repository/TutorialRepositoryTest.php
git rm tests/Unit/Repository/GroupRepositoryTest.php
```

- [ ] **Step 2: Update `ContainerFactory` — drop the two repo bindings, bind the catalog**

Open `src/Bootstrap/ContainerFactory.php`. Find these two lines:

```php
            \EmailConfig\Repository\TutorialRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\TutorialRepository($p, $c->dbTablePrefix()),
            \EmailConfig\Repository\GroupRepository::class => static fn (Config $c, PDO $p) =>
                new \EmailConfig\Repository\GroupRepository($p, $c->dbTablePrefix()),
```

Replace with:

```php
            \EmailConfig\Catalog\TutorialCatalog::class => static fn () =>
                new \EmailConfig\Catalog\TutorialCatalog(),
```

Also update the `HomeController` binding. Find:

```php
            \EmailConfig\Controller\HomeController::class => static fn (
                \EmailConfig\Repository\TutorialRepository $t,
                \EmailConfig\Repository\GroupRepository $g,
                \EmailConfig\Service\MobileDetector $m,
                \Twig\Environment $twig,
                Config $c,
            ) => new \EmailConfig\Controller\HomeController(
                $t,
                $g,
                $m,
                $twig,
                $c->baseUrl(),
            ),
```

Replace with:

```php
            \EmailConfig\Controller\HomeController::class => static fn (
                \EmailConfig\Catalog\TutorialCatalog $catalog,
                \EmailConfig\Service\MobileDetector $m,
                \Twig\Environment $twig,
                Config $c,
            ) => new \EmailConfig\Controller\HomeController(
                $catalog,
                $m,
                $twig,
                $c->baseUrl(),
            ),
```

- [ ] **Step 3: Update `ContainerFactoryTest`**

Open `tests/Unit/Bootstrap/ContainerFactoryTest.php`. It currently calls `$container->get(Config::class)` and `$container->get(Environment::class)`. Add a new assertion confirming the catalog binding:

```php
        self::assertInstanceOf(\EmailConfig\Catalog\TutorialCatalog::class, $container->get(\EmailConfig\Catalog\TutorialCatalog::class));
```

Place it inside `test_builds_container_with_core_bindings` after the existing two `assertInstanceOf` calls.

- [ ] **Step 4: Run the full suite**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: all green now (the only previously failing tests — `TutorialRepositoryTest`, `GroupRepositoryTest`, and the ones depending on `Tutorial(int, ...)` — are gone). LogRepositoryTest still uses `int $tutorialId`; that's Task 8.

Actually — wait. `TutorialControllerTest::test_success_logs_with_tutorial_slug` (added in Task 5) is still skipped. That's OK.

- [ ] **Step 5: Run PHPStan**

Run: `vendor/bin/phpstan analyse src --level=8`
Expected: 0 errors.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "refactor(repo): drop TutorialRepository+GroupRepository; bind TutorialCatalog"
```

---

## Task 8: `LogRepository.record()` takes slug; slim `schema.sql`; unskip the test

**Files:**
- Modify: `src/Repository/LogRepository.php`
- Modify: `tests/Unit/Repository/LogRepositoryTest.php`
- Modify: `tests/Integration/TutorialControllerTest.php` (remove skip)
- Modify: `database/schema.sql`

- [ ] **Step 1: Update `LogRepository::record()` signature**

In `src/Repository/LogRepository.php`, change the method:

```php
    public function record(string $email, string $tutorialSlug, string $ip): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO {$this->prefix}log (email, tutorial, data_hora, IP)
             VALUES (:email, :tutorial, :ts, :ip)"
        );
        $stmt->execute([
            'email' => $email,
            'tutorial' => $tutorialSlug,
            'ts' => date('Y-m-d H:i:s'),
            'ip' => $ip,
        ]);
        return (int) $this->pdo->lastInsertId();
    }
```

Only the second parameter changes (`int $tutorialId` → `string $tutorialSlug`) and the executed array key value.

- [ ] **Step 2: Update `LogRepositoryTest`**

Open `tests/Unit/Repository/LogRepositoryTest.php`. Update the schema in `test_record_inserts_row_and_returns_id`:

```php
        $pdo->exec('CREATE TABLE CE_log (id_log INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, tutorial TEXT, data_hora TEXT, IP TEXT)');
```

(The change: `tutorial INTEGER` → `tutorial TEXT`.)

Update the assertion to use a slug:

```php
        $id = $repo->record('foo@bar.com', 'iphone-imap', '10.0.0.1');

        self::assertSame(1, $id);
        $row = $pdo->query('SELECT * FROM CE_log')->fetch();
        self::assertSame('foo@bar.com', $row['email']);
        self::assertSame('iphone-imap', (string) $row['tutorial']);
        self::assertSame('10.0.0.1', $row['IP']);
```

In `test_find_id_by_md5_hash`, update the schema line and the INSERT:

```php
        $pdo->exec('CREATE TABLE CE_log (id_log INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, tutorial TEXT, data_hora TEXT, IP TEXT)');
        $pdo->exec("INSERT INTO CE_log VALUES (7,'x@y.z','blackberry','2026-01-01 00:00:00','1.1.1.1')");
```

In `test_find_by_hash_with_sqlite_uses_php_side_scan`, same schema + INSERT update:

```php
        $pdo->exec('CREATE TABLE CE_log (id_log INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, tutorial TEXT, data_hora TEXT, IP TEXT)');
        $pdo->exec("INSERT INTO CE_log VALUES (42,'foo@bar.com','iphone-imap','2026-01-01 00:00:00','127.0.0.1')");
```

`test_find_by_hash_does_not_swallow_pdo_errors_on_non_sqlite_driver` creates no table on purpose — leave it as-is.

- [ ] **Step 3: Remove the `markTestSkipped` from `test_success_logs_with_tutorial_slug`**

In `tests/Integration/TutorialControllerTest.php`, delete the first line of `test_success_logs_with_tutorial_slug` that calls `$this->markTestSkipped(...)`.

- [ ] **Step 4: Run the affected tests**

Run: `vendor/bin/phpunit tests/Unit/Repository/LogRepositoryTest.php tests/Integration/TutorialControllerTest.php`
Expected: PASS.

- [ ] **Step 5: Slim down `database/schema.sql`**

Replace `database/schema.sql` with:

```sql
-- Tables for the email config tutorial generator (MySQL/MariaDB).
-- Prefix is configurable via DB_TABLE_PREFIX; this file uses CE_ as the legacy default.
-- The tutorial catalog (templates/tutorials/*.html.twig) is the source of truth for
-- which tutorials exist; only the log + analytics tables are persisted.

CREATE TABLE IF NOT EXISTS `CE_log` (
    `id_log` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `tutorial` VARCHAR(64) NOT NULL,
    `data_hora` DATETIME NOT NULL,
    `IP` VARCHAR(64) NOT NULL,
    INDEX `idx_log_tutorial` (`tutorial`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `CE_analytics` (
    `id_analytic` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `id_log` INT UNSIGNED NOT NULL,
    `funcionou` TINYINT(1) NOT NULL,
    INDEX `idx_an_log` (`id_log`),
    CONSTRAINT `fk_an_log` FOREIGN KEY (`id_log`) REFERENCES `CE_log`(`id_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Changes from the previous version:
- `CE_grupos` table — DELETED
- `CE_tutoriais` table — DELETED
- `CE_log.tutorial`: `INT UNSIGNED NOT NULL` → `VARCHAR(64) NOT NULL`
- `CE_log` FK on `tutorial` → `CE_tutoriais(id_tutorial)` — REMOVED (no longer a foreign key; it's a slug)
- `idx_log_tutorial` — KEPT (still useful for "all logs for tutorial X" queries)

- [ ] **Step 6: Run the full suite**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: all green.

- [ ] **Step 7: Run PHPStan**

Run: `vendor/bin/phpstan analyse src --level=8`
Expected: 0 errors.

- [ ] **Step 8: Commit**

```bash
git add src/Repository/LogRepository.php tests/Unit/Repository/LogRepositoryTest.php tests/Integration/TutorialControllerTest.php database/schema.sql
git commit -m "refactor(db): CE_log.tutorial is a slug string; drop CE_tutoriais+CE_grupos tables"
```

---

## Task 9: Add `DB_DRIVER` and `DB_PATH` to `Config`

**Files:**
- Modify: `src/Config/Config.php`
- Modify: `tests/Unit/Config/ConfigTest.php`

- [ ] **Step 1: Write the failing tests**

Append to `tests/Unit/Config/ConfigTest.php` (before the closing `}`):

```php
    public function test_db_driver_defaults_to_mysql_when_unset(): void
    {
        $env = $this->validEnv();
        unset($env['DB_DRIVER']);
        $config = new Config($env);
        self::assertSame('mysql', $config->dbDriver());
    }

    public function test_db_driver_accepts_mysql(): void
    {
        $env = $this->validEnv();
        $env['DB_DRIVER'] = 'mysql';
        self::assertSame('mysql', new Config($env)->dbDriver());
    }

    public function test_db_driver_accepts_sqlite(): void
    {
        $env = $this->validEnv();
        $env['DB_DRIVER'] = 'sqlite';
        self::assertSame('sqlite', new Config($env)->dbDriver());
    }

    public function test_db_driver_rejects_unknown(): void
    {
        $env = $this->validEnv();
        $env['DB_DRIVER'] = 'pgsql';
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/DB_DRIVER/');
        (new Config($env))->dbDriver();
    }

    public function test_db_path_returns_resolved_path(): void
    {
        $env = $this->validEnv();
        $env['DB_PATH'] = 'var/db.sqlite';
        $config = new Config($env, '/app');
        self::assertSame('/app/var/db.sqlite', $config->dbPath());
    }

    public function test_db_path_throws_when_sqlite_driver_without_path(): void
    {
        $env = $this->validEnv();
        $env['DB_DRIVER'] = 'sqlite';
        unset($env['DB_PATH']);
        $config = new Config($env);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/DB_PATH/');
        $config->dbPath();
    }
```

Note: the test file uses `new Config([])->baseUrl()`-style without parens in the original. PHP 8.3 needs parens around the `new` expression. The existing tests already wrap as `(new Config([]))->baseUrl()`. Match that style.

For the lines above, fix:
- `self::assertSame('mysql', new Config($env)->dbDriver());` → `self::assertSame('mysql', (new Config($env))->dbDriver());`
- `self::assertSame('sqlite', new Config($env)->dbDriver());` → `self::assertSame('sqlite', (new Config($env))->dbDriver());`
- `(new Config($env))->dbDriver();` already has parens — leave.

- [ ] **Step 2: Run — confirm failures**

Run: `vendor/bin/phpunit tests/Unit/Config/ConfigTest.php`
Expected: 6 new tests, all FAIL with "Call to undefined method".

- [ ] **Step 3: Implement `dbDriver()` and `dbPath()`**

In `src/Config/Config.php`, add these two methods (place after `dbTablePrefix()`):

```php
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
```

- [ ] **Step 4: Re-run tests**

Run: `vendor/bin/phpunit tests/Unit/Config/ConfigTest.php`
Expected: PASS (existing tests + 6 new = 13 total).

- [ ] **Step 5: PHPStan**

Run: `vendor/bin/phpstan analyse src --level=8`
Expected: 0 errors.

- [ ] **Step 6: Commit**

```bash
git add src/Config/Config.php tests/Unit/Config/ConfigTest.php
git commit -m "feat(config): add dbDriver() and dbPath() for SQLite support"
```

---

## Task 10: Branch the PDO factory by driver in `ContainerFactory`

**Files:**
- Modify: `src/Bootstrap/ContainerFactory.php`

- [ ] **Step 1: Update the PDO binding**

In `src/Bootstrap/ContainerFactory.php`, replace the existing `PDO::class` binding with:

```php
            PDO::class => static function (Config $c): PDO {
                if ($c->dbDriver() === 'sqlite') {
                    $dbPath = $c->dbPath();
                    $dbDir = dirname($dbPath);
                    if (!is_dir($dbDir)) {
                        mkdir($dbDir, 0o775, true);
                    }
                    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);
                    $pdo->exec('PRAGMA foreign_keys = ON');
                    return $pdo;
                }
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $c->dbHost(),
                    $c->dbPort(),
                    $c->dbName()
                );
                return new PDO($dsn, $c->dbUser(), $c->dbPass(), [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            },
```

Changes:
- Branch on `$c->dbDriver()`
- SQLite path: `mkdir -p` the DB file's parent dir; construct with `sqlite:` DSN; enable FK enforcement via PRAGMA
- MySQL path: unchanged

Note: `ATTR_EMULATE_PREPARES => false` is omitted on the SQLite branch because the SQLite driver doesn't support it (and would throw).

- [ ] **Step 2: Run the existing container test**

Run: `vendor/bin/phpunit tests/Unit/Bootstrap/ContainerFactoryTest.php`
Expected: PASS — the test constructs a container with valid mysql env vars, so the mysql branch runs.

- [ ] **Step 3: Run the full suite + PHPStan**

```
vendor/bin/phpunit tests/Unit/ tests/Integration/
vendor/bin/phpstan analyse src --level=8
```
Expected: all green.

- [ ] **Step 4: Commit**

```bash
git add src/Bootstrap/ContainerFactory.php
git commit -m "feat(db): PDO factory branches on dbDriver (mysql or sqlite)"
```

---

## Task 11: SQLite schema file

**Files:**
- Create: `database/schema.sqlite.sql`

- [ ] **Step 1: Create the SQLite schema**

```sql
-- Tables for the email config tutorial generator (SQLite).
-- The tutorial catalog (templates/tutorials/*.html.twig) is the source of truth for
-- which tutorials exist; only the log + analytics tables are persisted.

CREATE TABLE IF NOT EXISTS CE_log (
    id_log     INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT NOT NULL,
    tutorial   TEXT NOT NULL,
    data_hora  TEXT NOT NULL,
    IP         TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_log_tutorial ON CE_log(tutorial);

CREATE TABLE IF NOT EXISTS CE_analytics (
    id_analytic INTEGER PRIMARY KEY AUTOINCREMENT,
    id_log      INTEGER NOT NULL,
    funcionou   INTEGER NOT NULL,
    FOREIGN KEY (id_log) REFERENCES CE_log(id_log)
);
CREATE INDEX IF NOT EXISTS idx_an_log ON CE_analytics(id_log);
```

- [ ] **Step 2: Smoke-test that the schema applies cleanly**

```bash
rm -f /tmp/schema-test.sqlite
sqlite3 /tmp/schema-test.sqlite < database/schema.sqlite.sql
sqlite3 /tmp/schema-test.sqlite '.schema'
rm -f /tmp/schema-test.sqlite
```
Expected: both CREATE TABLE statements echoed back; no SQL errors.

If `sqlite3` isn't installed on the dev box, skip this smoke test — Task 13's live verification covers it.

- [ ] **Step 3: Commit**

```bash
git add database/schema.sqlite.sql
git commit -m "feat(db): SQLite-compatible schema for log + analytics"
```

---

## Task 12: Switch `.env.example` to SQLite default; document quick-start

**Files:**
- Modify: `.env.example`
- Modify: `README.md`

- [ ] **Step 1: Rewrite `.env.example`**

Replace the file contents with:

```
APP_ENV=dev
APP_DEBUG=false
APP_BASE_URL=http://localhost:8000

# DB_DRIVER: 'sqlite' (zero-dependency local) or 'mysql' (production).
DB_DRIVER=sqlite

# --- SQLite (used when DB_DRIVER=sqlite) ---
DB_PATH=var/db.sqlite

# --- MySQL (used when DB_DRIVER=mysql) ---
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

Note that `DB_TABLE_PREFIX` still needs to be set even for SQLite (the repositories use it in SQL strings).

- [ ] **Step 2: Update the README "Setup" section**

Open `README.md`. Find the "Setup" block:

```bash
composer install
cp .env.example .env
# Edit .env with your local DB credentials.
mysql -u root -p < database/schema.sql
php -S 127.0.0.1:8000 -t public/
```

Replace with:

```bash
composer install
cp .env.example .env
mkdir -p var
sqlite3 var/db.sqlite < database/schema.sqlite.sql   # or `php -r "new PDO('sqlite:var/db.sqlite')->exec(file_get_contents('database/schema.sqlite.sql'));"` if sqlite3 isn't installed
php -S 127.0.0.1:8000 -t public/
```

Then visit http://127.0.0.1:8000/.

For production with MySQL, edit `.env` to set `DB_DRIVER=mysql` plus the `DB_HOST`/`DB_PORT`/etc. variables, then:

```bash
mysql -u root -p < database/schema.sql
```

(Replace the old "Then visit http://127.0.0.1:8000/" line with the longer block above.)

- [ ] **Step 3: Commit**

```bash
git add .env.example README.md
git commit -m "docs(env): default to SQLite for zero-dep local dev; document mysql opt-in"
```

---

## Task 13: End-to-end verification

**Files:** none (verification only)

- [ ] **Step 1: Full test suite**

Run: `vendor/bin/phpunit tests/Unit/ tests/Integration/`
Expected: all green. Test count: original 73 minus deleted repository tests (~3) plus new catalog tests (7) + 6 new Config tests + 1 new TutorialController test ≈ 84.

- [ ] **Step 2: PHPStan level 8**

Run: `vendor/bin/phpstan analyse src --level=8`
Expected: 0 errors.

- [ ] **Step 3: PHP-CS-Fixer**

Run: `vendor/bin/php-cs-fixer fix --dry-run --diff`
Expected: no fixes needed. If drift, run `vendor/bin/php-cs-fixer fix` and commit:

```bash
git add -A
git commit -m "style: cs-fixer auto-fixes"
```

- [ ] **Step 4: Live SQLite smoke test (zero external dependencies)**

```bash
# Fresh state
rm -rf var/db.sqlite var/log var/cache .env
cp .env.example .env
mkdir -p var
# Initialize the SQLite DB via PHP (no sqlite3 CLI needed)
php -r '$pdo = new PDO("sqlite:var/db.sqlite"); foreach (preg_split("/;\s*\n/", trim(file_get_contents("database/schema.sqlite.sql"), "; \t\n\r"), -1, PREG_SPLIT_NO_EMPTY) as $stmt) { $pdo->exec($stmt); } echo "ok\n";'

# Boot the server
php -S 127.0.0.1:8000 -t public/ 2>/tmp/srv-err &
SERVER_PID=$!
sleep 1

# Home page renders
curl -s -c /tmp/cookies.txt -o /tmp/home.html -w "home=%{http_code}\n" http://127.0.0.1:8000/

# Has CSRF tokens
echo -n "csrf_inputs="; grep -c 'name="csrf_value"' /tmp/home.html

# Has tutorial options keyed by slug
echo -n "iphone-imap_option="; grep -c 'value="iphone-imap"' /tmp/home.html

# POST a real tutorial generation with CSRF
TOKEN_NAME=$(grep -oE 'name="csrf_name" value="[^"]+"' /tmp/home.html | head -1 | sed 's/.*value="\([^"]*\)".*/\1/')
TOKEN_VALUE=$(grep -oE 'name="csrf_value" value="[^"]+"' /tmp/home.html | head -1 | sed 's/.*value="\([^"]*\)".*/\1/')
curl -s -X POST -b /tmp/cookies.txt \
     --data-urlencode "email=test@hostnet.com.br" \
     --data-urlencode "tutorial=blackberry" \
     --data-urlencode "csrf_name=$TOKEN_NAME" \
     --data-urlencode "csrf_value=$TOKEN_VALUE" \
     -w "tut-blackberry=%{http_code}\n" \
     -o /tmp/tut.html http://127.0.0.1:8000/tutorial

# Verify the log row landed in SQLite
echo -n "log_row_count="
php -r 'echo (new PDO("sqlite:var/db.sqlite"))->query("SELECT COUNT(*) FROM CE_log")->fetchColumn(), "\n";'

# Static asset
curl -s -o /dev/null -w "css=%{http_code}\n" http://127.0.0.1:8000/assets/bootstrap/css/bootstrap.min.css
curl -s -o /dev/null -w "originals=%{http_code}\n" http://127.0.0.1:8000/assets/originals/iphone-imap/Img1.png
curl -s -o /dev/null -w "logo=%{http_code}\n" http://127.0.0.1:8000/assets/img/hostnet-logo.png

kill $SERVER_PID 2>/dev/null
```

Expected:
- `home=200`
- `csrf_inputs=1`
- `iphone-imap_option=1`
- `tut-blackberry=200` (or 500 if `test@hostnet.com.br` DNS check fails on this machine — in that case the body should contain the DNS-error alert)
- `log_row_count=1`
- `css=200`, `originals=200`, `logo=200`

- [ ] **Step 5: Branch summary**

```bash
git log --oneline e70f144..HEAD
```
Expected: roughly 13 commits — one per task above.

- [ ] **Step 6: No commit required for verification**

This task is verification only. Do NOT create an empty commit.

---

## Self-Review (for the plan author)

After this plan was drafted, the following self-checks were applied:

**1. Spec coverage:**

| Spec requirement | Task |
|---|---|
| Drop CE_tutoriais and CE_grupos tables | Task 8 |
| Drop TutorialRepository + GroupRepository | Task 7 |
| Static catalog keyed by slug | Tasks 1, 2 |
| Rename templates to slugs | Task 3 |
| Rename originals dirs to slugs | Task 3 |
| Update controllers to use catalog | Tasks 4, 5 |
| URL/form uses slug instead of int | Tasks 5, 6 |
| Tutorial VO uses slug not int | Task 1 |
| Drop TutorialStatus enum (catalog is implicit "published only") | Task 1 |
| LogRepository accepts slug | Task 8 |
| schema.sql slim-down | Task 8 |
| SQLite driver support in PDO factory | Tasks 9, 10 |
| SQLite schema file | Task 11 |
| .env.example defaults to SQLite | Task 12 |
| README quick-start updated | Task 12 |
| Zero external deps for local dev | Task 13 (verified) |

All 15 spec items have an explicit task.

**2. Placeholder scan:** No "TBD", no "implement similarly", no "add appropriate error handling". Every step shows the actual code or the exact diff.

**3. Type consistency:**
- `Tutorial::$slug` (string), `$name` (string), `$groupSlug` (string) — consistent in Task 1, used in Tasks 2, 3, 4, 5, 8
- `TutorialGroup::$slug` (string), `$name` (string) — consistent in Task 1, used in Tasks 2, 4
- `TutorialCatalog::all(): list<Tutorial>` etc. — defined in Task 2, called in Tasks 4 (HomeController), 5 (TutorialController), 7 (container)
- `TutorialCatalog::findBySlug(string): ?Tutorial` — defined in Task 2, called in Task 5
- `LogRepository::record(string $email, string $tutorialSlug, string $ip): int` — defined in Task 8, called from TutorialController in Task 5
- `Config::dbDriver(): string` ('mysql'|'sqlite') — defined in Task 9, used in Task 10
- `Config::dbPath(): string` — defined in Task 9, used in Task 10
- The 7+1 Twig context vars in TutorialRenderer (`tutorial`, `tutorialDir`, `email`, `domain`, `accountName`, `accountUser`, `contaId`, `localPart`) — consistent with the prior modernization and now the renderer uses `$tutorial->slug` for both the template name AND the `tutorialDir` value, which matches the renamed originals dirs.

**4. Ordering risks acknowledged:**
- Task 5 leaves `TutorialControllerTest::test_success_logs_with_tutorial_slug` failing until Task 8 (documented as a `markTestSkipped` in Task 5, removed in Task 8). This is unavoidable because the test mocks `LogRepository::record(string, string, string)` but the real signature is still `(string, int, string)` until Task 8 lands.
- The container test will fail between Task 5 and Task 7 because `HomeController` no longer accepts the two repos. Tasks 5-7 should land in quick succession; if a green CI is required between them, mark `ContainerFactoryTest` skipped during the window.

**5. Risk:** Task 3 is the biggest atomic operation (24 file renames + 21 directory renames + 1 source file + 1 test rewrite, all in one commit). A pre-commit dry-run check (`git status`) is worth running before the commit. Task 13's live SQLite boot is the canary that catches anything the unit/integration suite missed.
