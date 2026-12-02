---
kind: build_system
name: Laravel Build & Deployment Pipeline (Docker + GitHub Actions)
category: build_system
scope:
    - '**'
source_files:
    - Dockerfile
    - Dockerfile.prod
    - docker-compose.yml
    - docker-compose.prod.yml
    - .github/workflows/ci-cd.yml
    - deploy.sh
    - package.json
    - vite.config.js
    - composer.json
    - phpunit.xml
    - docker/production/nginx.conf
    - docker/production/php.ini
    - docker/production/supervisord.conf
    - docker/production/entrypoint.sh
---

## Build System Overview

RSV Core System is a Laravel 13 / Filament 5 application built with a multi-stage Docker pipeline and GitHub Actions CI/CD. The build combines PHP dependency management (Composer), frontend asset compilation (Vite + Tailwind CSS v4), and containerized deployment to GitHub Container Registry (GHCR).

## Tools and Frameworks

- **PHP**: `^8.3` runtime, `php:8.4-fpm-alpine` in production images.
- **Composer**: dependency manager; `composer install --no-dev --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-reqs` in the prod image.
- **Node.js**: `22` via `node:22-alpine`; Vite 8 builds assets from `resources/css/app.css`, `resources/css/filament/admin/theme.css`, and `resources/js/app.js`.
- **Nginx + Supervisor**: production image runs Nginx (port 80) and Supervisor to manage PHP-FPM and queue workers.
- **Docker Compose**: two compose files — `docker-compose.yml` for local dev (MariaDB 11 on port 3308, app on 8001) and `docker-compose.prod.yml` for production (pulls prebuilt GHCR image).
- **GitHub Actions**: CI/CD pipeline under `.github/workflows/ci-cd.yml`.
- **PHPUnit 12** with SQLite in-memory database for tests (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`).
- **Laravel Pint** for code style enforcement.

## Key Files

- `Dockerfile` — development image (PHP 8.4-cli, artisan serve on 8000).
- `Dockerfile.prod` — three-stage production image: Composer builder → Node/Vite frontend builder → PHP-FPM+Nginx+Supervisor runtime.
- `docker-compose.yml` — local dev stack (app + MariaDB 11).
- `docker-compose.prod.yml` — production stack pulling `${IMAGE_NAME:-ghcr.io/dikksap/laravel_rsvhelmet:latest}`.
- `.github/workflows/ci-cd.yml` — test, build, push, deploy pipeline.
- `deploy.sh` — manual server-side deployment script.
- `package.json` — Vite scripts (`build`, `dev`).
- `vite.config.js` — inputs, Tailwind v4 plugin, bunny font loader.
- `composer.json` — dependencies, autoload PSR-4, Composer scripts (`setup`, `dev`, `test`, post-hooks).
- `phpunit.xml` — Unit + Feature test suites, SQLite in-memory DB.
- `docker/production/nginx.conf`, `php.ini`, `supervisord.conf`, `entrypoint.sh` — runtime configuration.

## Multi-Stage Production Image Architecture

`Dockerfile.prod` defines three stages:

1. **composer-builder** (`composer:2`): installs only production deps (`--no-dev`) into `/app/vendor`.
2. **frontend-builder** (`node:22-alpine`): runs `npm ci`, copies vendor dir (Filament theme needs it), then `npm run build` to produce `public/build`.
3. **production** (`php:8.4-fpm-alpine`): installs Nginx, Supervisor, PHP extensions (`pdo_mysql`, `bcmath`, `gd`, `intl`, `zip`, `opcache`, `pcntl`), copies app source plus `vendor` and compiled `public/build`, sets ownership to `www-data`, exposes port 80, entrypoint runs `supervisord`.

The development `Dockerfile` is minimal: PHP 8.4-cli with `artisan serve --host=0.0.0.0 --port=8000`.

## CI/CD Pipeline (`.github/workflows/ci-cd.yml`)

Three jobs chained by `needs`:

1. **test** (runs on every push/PR):
   - Sets up PHP 8.4 + Node 22.
   - Caches Composer deps keyed on `composer.lock`.
   - Runs `composer install`, `npm ci`, `npm run build`.
   - Enforces code style via `vendor/bin/pint --test`.
   - Generates app key, runs `php artisan test --compact` with SQLite in-memory DB.

2. **build-and-push** (skipped on PRs):
   - Builds `Dockerfile.prod` with `docker/setup-buildx-action@v3`.
   - Logs into GHCR using `github.actor` + `secrets.GITHUB_TOKEN`.
   - Tags: `latest` (only on `refs/heads/master`), short SHA, and git tag ref.
   - Uses GHA cache (`type=gha`) for build layers.

3. **deploy** (only on master pushes, not PRs):
   - Conditionally checks for `SSH_HOST` secret; skips if absent.
   - SSHes into remote host (`appleboy/ssh-action@v1.2.0`) and runs:
     - `docker login ghcr.io`
     - `docker compose -f docker-compose.prod.yml pull app`
     - `docker compose -f docker-compose.prod.yml up -d --remove-orphans`
     - `php artisan config:cache`, `route:cache`, `view:cache`

## Conventions and Constraints

- **Environment variables are mandatory at runtime**: `APP_KEY`, `DB_PASSWORD`, and `DB_ROOT_PASSWORD` are enforced via `${VAR:?...}` syntax in both compose files; missing values abort startup.
- **Production image excludes dev dependencies**: Composer stage uses `--no-dev`; the final image copies only `vendor` from the builder stage.
- **Frontend assets are rebuilt per-deploy**: The Node stage copies `vendor` (required by Filament's custom theme) before running `npm run build`, ensuring compiled assets include Filament resources.
- **Database migrations run on container start**: `RUN_MIGRATIONS=true` env var drives migration execution inside the container (referenced in `docker-compose.prod.yml`).
- **Storage/logs directories are mounted as named volumes** in production (`app_storage`, `app_logs`) so data persists across container restarts.
- **Test suite uses SQLite in-memory DB**: `phpunit.xml` hardcodes `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`; no external DB required for tests.
- **Code style is enforced in CI**: `vendor/bin/pint --test` fails the pipeline on style violations.
- **Versioning strategy**: Docker tags use `latest` on `master` branch pushes, short SHA on all pushes, and the git tag itself when pushing a `v*.*.*` tag.
- **Local dev user mapping**: The dev compose file sets `user: "${UID:-1000}:${GID:-1000}"` so container-created files match the host user's permissions.
- **Timezone defaults to `Asia/Jakarta`** across all environments (compose files, Dockerfile, php.ini).
- **Deployment script `deploy.sh` mirrors the CI deploy steps**: pulls image, starts containers, waits 5 seconds, then caches config/routes/views and runs `storage:link`.