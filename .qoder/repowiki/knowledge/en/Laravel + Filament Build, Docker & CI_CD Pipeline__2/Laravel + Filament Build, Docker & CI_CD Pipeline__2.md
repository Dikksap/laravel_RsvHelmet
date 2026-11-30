---
kind: build_system
name: Laravel + Filament Build, Docker & CI/CD Pipeline
category: build_system
scope:
    - '**'
source_files:
    - composer.json
    - package.json
    - vite.config.js
    - phpunit.xml
    - Dockerfile
    - Dockerfile.prod
    - docker-compose.yml
    - docker-compose.prod.yml
    - .github/workflows/ci-cd.yml
    - deploy.sh
    - docker/production/nginx.conf
    - docker/production/php.ini
    - docker/production/supervisord.conf
    - docker/production/entrypoint.sh
---

## Overview

The project is a Laravel 13 / PHP 8.4 application with a Filament admin panel. Build and deployment are handled through three layers:

1. **Composer** for PHP dependency management (`composer.json`).
2. **Vite + Tailwind CSS v4** for frontend asset compilation (`vite.config.js`, `package.json`).
3. **Docker + GitHub Actions** for containerization, testing, image publishing to GHCR, and optional SSH-based server deployment.

There is no Makefile; orchestration lives in shell scripts and YAML files.

## Key Files

- `composer.json` — PHP dependencies, autoload PSR-4, Composer script hooks (`setup`, `dev`, `test`, `post-autoload-dump`, `post-update-cmd`, `post-root-package-install`, `post-create-project-cmd`).
- `package.json` — Vite build/dev scripts, Tailwind CSS v4, `laravel-vite-plugin`.
- `vite.config.js` — Inputs: `resources/css/app.css`, `resources/css/filament/admin/theme.css`, `resources/js/app.js`; dev server on port `5174` with HMR refresh.
- `phpunit.xml` — Unit + Feature test suites, source coverage over `app/`, in-memory SQLite for tests.
- `Dockerfile` — Development image based on `php:8.4-cli`, exposes port 8000, runs `php artisan serve`.
- `Dockerfile.prod` — Multi-stage production image (see Architecture below).
- `docker-compose.yml` — Local dev stack: `app` (built from `.`) + `db` (MariaDB 11), host user passthrough via `${UID:-1000}:${GID:-1000}`.
- `docker-compose.prod.yml` — Production stack pulling prebuilt image `${IMAGE_NAME:-ghcr.io/dikksap/laravel_rsvhelmet:latest}`, MariaDB with explicit `utf8mb4_unicode_ci` collation and `+07:00` timezone.
- `.github/workflows/ci-cd.yml` — Three jobs: `test`, `build-and-push`, `deploy`.
- `deploy.sh` — Manual one-shot deploy script mirroring the CI deploy steps.
- `docker/production/` — Runtime config: `nginx.conf`, `php.ini`, `supervisord.conf`, `entrypoint.sh`.

## Architecture

### Multi-stage Dockerfile.prod

Three stages, each isolated:

1. **`composer-builder`** (`composer:2`): installs only production deps (`--no-dev --no-scripts --optimize-autoloader --ignore-platform-reqs`) into `/app/vendor`.
2. **`frontend-builder`** (`node:22-alpine`): runs `npm ci`, then `npm run build`. It copies `vendor` from stage 1 because Filament's custom theme requires vendor CSS and view templates during the Vite build.
3. **`production`** (`php:8.4-fpm-alpine`): final runtime with Nginx + Supervisor + PHP-FPM. Copies app source, vendor assets, and compiled `public/build` from prior stages. Exposes port 80, entrypoint runs `supervisord`.

PHP extensions installed in all relevant stages: `pdo_mysql`, `bcmath`, `gd`, `intl`, `zip`, `opcache`, `pcntl`.

### Compose stacks

- **Dev** (`docker-compose.yml`): mounts the working tree as a volume so code changes are live; binds `8001:8000`.
- **Prod** (`docker-compose.prod.yml`): pulls a prebuilt image from GHCR; persists `storage/app/public` and `storage/logs` via named volumes; sets `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.

### GitHub Actions CI/CD

Triggered on push/PR to `master` and on tags matching `v*.*.*`.

- **`test` job** (runs on every PR/push):
  - Sets up PHP 8.4 + Node.js 22.
  - Caches Composer deps keyed by `composer.lock`.
  - Runs `composer install`, `npm ci`, `npm run build`.
  - Enforces style via `vendor/bin/pint --test`.
  - Generates `.env` + key, then runs `php artisan test --compact` against in-memory SQLite.

- **`build-and-push` job** (only non-PR pushes):
  - Builds `Dockerfile.prod` with `docker/build-push-action@v6`.
  - Tags: `latest` (only on `refs/heads/master`), short SHA, and tag ref.
  - Uses GHCR cache (`type=gha`).

- **`deploy` job** (only on `refs/heads/master`, non-PR):
  - Conditionally enabled if `secrets.SSH_HOST` exists.
  - SSHes into the remote server, logs into GHCR, pulls the new image via `docker compose -f docker-compose.prod.yml pull app`, restarts containers, then runs `config:cache`, `route:cache`, `view:cache` inside the app container.

### Manual Deployment

`deploy.sh` mirrors the CI deploy sequence: validates `.env` exists, pulls the image, starts containers, waits 5 seconds, then caches config/routes/views and creates the storage symlink.

## Conventions and Constraints

- **PHP version**: `^8.3` in `composer.json` and `php:8.4-*` in Dockerfiles; CI uses `shivammathur/setup-php@v2` with PHP 8.4.
- **Node version**: `22` in CI (`actions/setup-node@v4`) and `node:22-alpine` in the prod builder stage.
- **Frontend toolchain**: Vite 8 + Tailwind CSS v4 via `@tailwindcss/vite`; inputs are explicitly declared in `vite.config.js`.
- **Filament integration**: The prod builder copies `vendor` from the Composer stage before running `npm run build` because Filament's custom theme needs vendor CSS and views at build time (commented in `Dockerfile.prod`).
- **Composer script hooks**:
  - `post-autoload-dump` runs `artisan package:discover` and `artisan filament:upgrade`.
  - `post-update-cmd` publishes Laravel assets.
  - `post-root-package-install` copies `.env.example` to `.env`.
  - `post-create-project-cmd` generates the app key and runs migrations gracefully.
- **Testing**: PHPUnit 12 with two suites (`Unit`, `Feature`); tests use an in-memory SQLite database (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) both locally and in CI.
- **Code quality**: Laravel Pint is enforced in CI via `vendor/bin/pint --test`.
- **Image registry**: GitHub Container Registry (`ghcr.io/dikksap/laravel_rsvhelmet`), authenticated via `github.actor` + `secrets.GITHUB_TOKEN`.
- **Tagging policy**: `latest` is only applied when pushing directly to `refs/heads/master`; other builds get short SHA and tag refs.
- **Production runtime**: Nginx + Supervisor + PHP-FPM; Nginx worker runs as `www-data` and `/var/lib/nginx/tmp/client_body` is created and chowned to `www-data` to avoid permission errors (documented in a comment in `Dockerfile.prod`).
- **Database**: MariaDB 11 with `utf8mb4_unicode_ci` collation and `+07:00` server timezone in production compose.
- **Environment variables**: Production compose requires `APP_KEY`, `DB_PASSWORD`, and `EXTERNAL_BARANG_API_URL`; missing required vars cause compose to fail (enforced by `${VAR:?message}` syntax).
- **Deployment target path**: CI SSH deploy assumes the remote directory `/opt/web/RSV_Helmet_Laravel` and uses `docker-compose.prod.yml` there.