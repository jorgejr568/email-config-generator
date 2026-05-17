# Email Config Generator

Generates per-user, per-client email configuration tutorials for the Hostnet
hosting service. Originally a 2016 PHP project; rewritten in 2026 as a
namespaced, Composer-autoloaded, test-covered application.

## Stack

- PHP 8.2+
- Slim Framework 4 (PSR-7 routing)
- PHP-DI 7 (PSR-11 container)
- Twig 3 (templating with autoescape)
- PDO (MySQL/MariaDB or SQLite, parameterised queries, no ORM)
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
| `src/Catalog/`   | `TutorialCatalog` — static map of 22 tutorials + 3 groups.   |
| `src/Controller/`| `HomeController`, `TutorialController`, `AnalyticsController`.|
| `src/Domain/`    | `EmailAddress`, `Tutorial`, `TutorialGroup`.                 |
| `src/Repository/`| `LogRepository`, `AnalyticsRepository` (PDO, slim).          |
| `src/Service/`   | `TutorialRenderer`, `ImageOverlayService`, `DomainChecker`, `MobileDetector`. |
| `src/Twig/`      | `OverlayExtension` exposing `overlay()`, `static_image()`, `asset()`. |
| `templates/`     | Twig templates (layouts, partials, one `.html.twig` per tutorial slug). |
| `database/`      | `schema.sql` (MySQL/MariaDB), `schema.sqlite.sql` (SQLite).  |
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
mkdir -p var
sqlite3 var/db.sqlite < database/schema.sqlite.sql
php -S 127.0.0.1:8000 -t public/
```

If `sqlite3` is not installed, initialize the DB via PHP instead:

```bash
php -r 'foreach (preg_split("/;\s*\n/", trim(file_get_contents("database/schema.sqlite.sql"), "; \t\n\r"), -1, PREG_SPLIT_NO_EMPTY) as $stmt) { (new PDO("sqlite:var/db.sqlite"))->exec($stmt); }'
```

Then visit http://127.0.0.1:8000/.

For production with MySQL, edit `.env` to set `DB_DRIVER=mysql` plus the `DB_HOST`/`DB_PORT`/etc. variables, then:

```bash
mysql -u root -p < database/schema.sql
```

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

## Testing

```bash
composer test        # PHPUnit
composer stan        # PHPStan level 8
composer cs          # Code style check (PSR-12)
composer cs-fix      # Auto-fix code style
```

## Adding a new tutorial

The tutorial catalog is static — no DB migration needed. To add a new tutorial:

1. Add an entry to the `TUTORIALS` const in `src/Catalog/TutorialCatalog.php`, e.g.:
   ```php
   ['slug' => 'thunderbird-flatpak', 'name' => 'Mozilla Thunderbird (Flatpak)', 'groupSlug' => 'desktop'],
   ```
   The `groupSlug` must match one of the three groups (`mobile`, `desktop`, `webmail`).
2. Drop the original PNG/JPG screenshots under `public/assets/originals/<slug>/`.
3. Create `templates/tutorials/<slug>.html.twig` using `{{ email }}`, `{{ domain }}`,
   `{{ accountName }}`, `{{ accountUser }}`, `{{ contaId }}`, `{{ localPart }}` for
   text interpolation, plus `{{ static_image(tutorialDir ~ '/imgN.png') }}` for plain
   screenshots and `{{ overlay(tutorialDir ~ '/imgN.png', [{text, x, y}]) }}` for ones
   with rendered text. Existing templates `iphone-imap.html.twig` (heavy image overlays)
   and `blackberry.html.twig` (text-only) are good references.

## License

MIT.
