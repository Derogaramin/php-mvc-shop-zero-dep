# Bazarche — Production-ready e-commerce store (Pure MVC, zero-dependency PHP)

A bilingual (fa/en) e-commerce store built with **pure MVC architecture** and
**zero external dependencies** — no Composer, no `vendor/`, no framework.

Built using the [`php-zero-dep`](https://github.com/andrbi102/php-zero-dep)
skill: production-ready PHP 8.3+ with only core extensions.

See [docs/README.md](docs/README.md) for full documentation.

## Quick start

```bash
cp .env.example .env
php scripts/migrate.php        # run migrations
php scripts/seed.php           # seed demo products
php -S 0.0.0.0:8080 -t public  # start dev server
```

Then open http://localhost:8080 — admin panel at `/admin`
(default credentials: `admin@bazarche.local` / `admin1234`).

## Status

Production profile `full` (F1–F10). See [CHANGELOG.md](docs/CHANGELOG.md).
