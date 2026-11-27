---
kind: build_system
name: Build & Deployment System — Multi-stage Docker, Vite/Filament Assets, GitHub Actions CI/CD
category: build_system
scope:
    - '**'
source_files:
    - Dockerfile
    - Dockerfile.prod
    - docker-compose.yml
    - docker-compose.prod.yml
    - .github/workflows/ci-cd.yml
    - docker/production/entrypoint.sh
    - docker/production/supervisord.conf
    - docker/production/nginx.conf
    - deploy.sh
    - composer.json
    - package.json
    - vite.config.js
    - phpunit.xml
---

## Overview

The project is a Laravel 13 + Filament application whose build and deployment pipeline is centered on **multi-stage Docker images**, **Vite** for frontend asset compilation, **Composer** for PHP dependencies, and a **GitHub Actions** workflow that runs tests, builds images, pushes them to GitHub Container Registry (GHCR), and optionally deploys via SSH.

There is no Makefile; orchestration lives in shell scripts (`deploy.sh`) and YAML definitions (`Dockerfile`, `Dockerfile.prod`, `docker-compose.yml`, `docker-compose.prod.yml`, `.github/workflows/ci-cd.yml`).

## Build Stages

### Development image (`Dockerfile`)
- Base: `php:8.4-cli` with system extensions `pdo_mysql`, `bcmath`, `gd`, `intl`, `zip`, `opcache`, `pcntl`.
- Copies Composer binary from a separate `composer:2` stage.
- Exposes port 8000 and runs `php artisan serve --host=0.0.0.0 --port=8000` as the container command.
- Used by `docker-compose.yml`, which mounts the source tree (`.` → `/var/www/html`) so hot-reload works during development.

### Production image (`Dockerfile.prod`) — three stages
1. **`composer-builder`** (`composer:2`): installs production-only deps (`--no-dev --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-reqs`).
2. **`frontend-builder`** (`node:22-alpine`): runs `npm ci` then `npm run build` (Vite). It copies `vendor/` from stage 1 because Filament's custom theme requires vendor CSS and view templates at build time.
3. **`production`** (`php:8.4-fpm-alpine`): installs Nginx, Supervisor, MySQL client, and the same PHP extensions as dev. Copies app source, vendor assets, and compiled `public/build`. Sets ownership to `www-data` and exposes port 80.

Entrypoint is `docker/production/entrypoint.sh`; process manager is Supervisor (`supervisord.conf`) running three programs:
- `php-fpm` (priority 10)
- `nginx` (priority 20)
- `queue-worker` running `php artisan queue:work --sleep=3 --tries=3 --max-time=3600` (priority 30, user `www-data`, logs to `storage/logs/worker.log`)

Nginx config (`docker/production/nginx.conf`) serves static assets with 1-year cache headers, proxies PHP to FPM on `127.0.0.1:9000`, sets `client_max_body_size 64M`, enables gzip, and denies hidden files.

### Entrypoint behavior (`docker/production/entrypoint.sh`)
- Creates Laravel storage/cache/session directories.
- Fixes permissions for `www-data`.
- Recreates `public/storage` symlink if missing.
- Optionally runs migrations when `RUN_MIGRATIONS=true` (default), polling DB connection up to 30 attempts before continuing.
- Runs `config:cache`, `route:cache`, `view:cache`, `filament:upgrade` before exec'ing Supervisor.

## Compose Files

- `docker-compose.yml` (development): builds from `./Dockerfile`, maps host UID/GID so mounted files are writable, forwards port 8001→8000, depends on a MariaDB 11 container with healthcheck.
- `docker-compose.prod.yml` (production): pulls prebuilt image `${IMAGE_NAME:-ghcr.io/dikksap/laravel_rsvhelmet:latest}`, exposes port 8001→80, persists `app_storage` and `app_logs` volumes, defines a `rsv_network` bridge network, passes all required env vars (`APP_KEY`, `DB_PASSWORD` etc. are marked required).

## Frontend Asset Pipeline

- `package.json`: private module using Vite 8 + Tailwind v4 + `laravel-vite-plugin`.
- `vite.config.js`: inputs are `resources/css/app.css`, `resources/css/filament/admin/theme.css`, `resources/js/app.js`. Uses `@tailwindcss/vite` plugin and `bunny('Instrument Sans')` font loader. Dev server runs on port 5174 with `strictPort: true` and ignores `storage/framework/views`.
- Build script: `npm run build` → `vite build`.
- The prod Dockerfile rebuilds assets inside the container so the final image contains only compiled `public/build`.

## Dependency Management

- PHP: `composer.json` pins `php ^8.3`, `laravel/framework ^13.17`, `filament/filament ^5.0`, plus domain packages (`barryvdh/laravel-dompdf`, `fibtegis/filament-infinite-scroll`, `mrpunyapal/filament-infinite-select`).
- Dev tools: `laravel/pint` (code style), `phpunit/phpunit ^12.5.12`, `mockery/mockery`, `fakerphp/faker`, `laravel/pail`, `laravel/pao`, `laravel/boost`.
- Node: `vite ^8.0.0`, `tailwindcss ^4.0.0`, `laravel-vite-plugin ^3.1`, `concurrently ^10.0.3`.
- Composer hooks:
  - `post-autoload-dump`: runs `artisan package:discover` and `artisan filament:upgrade`.
  - `post-update-cmd`: publishes Laravel assets.
  - `post-root-package-install` / `post-create-project-cmd`: generate key, create sqlite db, run migrations.
- Autoload PSR-4: `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`, `Tests\` → `tests/`.

## Testing

- PHPUnit 12 via `phpunit.xml` with two suites: `Unit` (`tests/Unit`) and `Feature` (`tests/Feature`).
- Test environment forces SQLite in-memory DB, array cache/session/mail drivers, disabled Telescope/Pulse/Nightwatch.
- Source coverage includes `app/`.
- CI runs `php artisan test --compact` after setting up `.env` and generating an app key.

## CI/CD (`.github/workflows/ci-cd.yml`)

Three jobs chained by `needs`:

1. **`test`** (runs on every push/PR):
   - PHP 8.4 + Node 22.
   - Caches Composer deps keyed on `composer.lock`.
   - Installs deps, runs `npm ci && npm run build`.
   - Enforces code style via `vendor/bin/pint --test`.
   - Runs PHPUnit against SQLite in-memory DB.

2. **`build-and-push`** (skipped on PRs):
   - Builds multi-stage image from `Dockerfile.prod` using `docker/setup-buildx-action` + `docker/build-push-action`.
   - Pushes to GHCR (`ghcr.io/dikksap/laravel_rsvhelmet`).
   - Tags: `latest` (only on `refs/heads/master`), short SHA, and git tag ref.
   - Uses GHA cache (`type=gha`).

3. **`deploy`** (only on `refs/heads/master`, not PRs):
   - Conditionally enabled only if `secrets.SSH_HOST` exists.
   - SSH-deploys by pulling the image via `docker compose -f docker-compose.prod.yml pull app`, then `up -d --remove-orphans`, followed by `config:cache`, `route:cache`, `view:cache`.

## Manual Deployment

`deploy.sh` is a local helper that:
- Requires `.env` to exist.
- Pulls latest image from GHCR.
- Starts containers with `docker compose -f docker-compose.prod.yml up -d --remove-orphans`.
- Waits 5 seconds, then caches config/routes/views and runs `storage:link`.
- Prints the URL `http://192.168.1.168:8001`.

## Versioning Strategy

- Image tags derive from Git refs via `docker/metadata-action`: branch `master` gets `latest`, commits get short SHA, annotated tags matching `v*.*.*` become image tags.
- No application-level version file; versioning is tied to Git tags pushed to the repository.

## Conventions Observed

- All runtime configuration is passed through environment variables; compose files use `${VAR:-default}` syntax with `?` markers for mandatory values (`DB_PASSWORD`, `APP_KEY`).
- Database migrations are opt-in per container lifecycle via `RUN_MIGRATIONS` (default `true`); CI skips them by relying on the image being built from a known-good state.
- Storage and cache directories are always created and chowned to `www-data` at container start.
- Static assets are served directly by Nginx with 1-year expiry; dynamic routes fall back to Laravel via `try_files $uri /index.php?$query_string`.
- Queue workers run as `www-data` with `--tries=3 --max-time=3600` and log to `storage/logs/worker.log`.
- Code style is enforced by Laravel Pint (`vendor/bin/pint --test`) as a CI gate.
- Tests run against an in-memory SQLite database — no external DB is required for the test job.