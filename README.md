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
- **Repository pattern** isolates SQL behind small classes per table.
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
