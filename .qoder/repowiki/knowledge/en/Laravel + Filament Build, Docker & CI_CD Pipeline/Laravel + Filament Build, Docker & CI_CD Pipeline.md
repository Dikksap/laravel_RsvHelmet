---
kind: build_system
name: Laravel + Filament Build, Docker & CI/CD Pipeline
category: build_system
scope:
    - '**'
source_files:
    - composer.json
    - package.json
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

The project is a Laravel 13 / Filament 5 application built with a multi-stage Docker pipeline and GitHub Actions CI/CD. There is no Makefile; build orchestration lives in `composer.json` scripts, `package.json`, two Dockerfiles, two `docker-compose.*.yml` files, a shell `deploy.sh`, and `.github/workflows/ci-cd.yml`.

## Build System Components

### PHP / Composer
- `composer.json` declares `php ^8.3` and Laravel 13.17 as the runtime baseline.
- Key scripts:
  - `composer setup` — installs deps, copies `.env.example`, runs `key:generate`, `migrate --force`, then `npm install` + `npm run build` (the canonical one-shot bootstrap).
  - `composer dev` — delegates to `php artisan dev` (Laravel Vite dev server via Laravel Boost).
  - `composer test` — clears config then runs PHPUnit.
  - `post-autoload-dump` runs `filament:upgrade` so Filament assets are refreshed on every `composer update/install`.
  - `post-update-cmd` re-publishes Laravel assets (`vendor:publish --tag=laravel-assets`).
- Dev-only tooling includes `laravel/pint` (code style), `laravel/pail`, `laravel/pao`, `mockery/mockery`, `nunomaduro/collision`, `phpunit/phpunit ^12.5.12`.

### Frontend / Node
- `package.json` uses Vite 8 + Tailwind CSS v4 via `@tailwindcss/vite`; the app is ESM (`"type": "module"`).
- Scripts: `npm run build` → `vite build`; `npm run dev` → `vite`. The optional `@laravel/multiplex` dependency is present but not wired into any script.
- Vite configuration and resources live under `resources/css`, `resources/js`, `resources/views`, and `vite.config.js`.

### Docker Images
Two images are maintained:

1. **Development image** (`Dockerfile`) — based on `php:8.4-cli`, exposes port 8000, runs `php artisan serve --host=0.0.0.0 --port=8000`. Installs PDO MySQL, bcmath, gd, intl, zip, opcache, pcntl extensions.

2. **Production image** (`Dockerfile.prod`) — three-stage build:
   - Stage 1 (`composer-builder`): `composer install --no-dev --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-reqs`.
   - Stage 2 (`frontend-builder`): `node:22-alpine`, runs `npm ci`, then `npm run build` after copying `vendor`, `vite.config.js`, `resources`, and `app` (Filament custom theme requires vendor CSS and view templates to compile).
   - Stage 3 (`production`): `php:8.4-fpm-alpine` + nginx + supervisor. Copies compiled assets from stage 2 and vendor from stage 1. Entrypoint is `/usr/local/bin/entrypoint.sh`, CMD is `supervisord -c /etc/supervisor/conf.d/supervisord.conf`. Exposes port 80.

Runtime configs live under `docker/production/`: `nginx.conf`, `php.ini`, `supervisord.conf`, `entrypoint.sh`.

### Docker Compose
- `docker-compose.yml` — development stack: builds the local `Dockerfile`, mounts source code as a volume, maps host UID/GID for writable storage/cache, runs MariaDB 11 on port 3308, healthchecks DB before starting app.
- `docker-compose.prod.yml` — production stack: pulls prebuilt image `${IMAGE_NAME:-ghcr.io/dikksap/laravel_rsvhelmet:latest}`, sets all required env vars (`APP_KEY`, `DB_PASSWORD`, etc.), persists `storage/app/public` and `storage/logs` as named volumes, connects app and db over a bridge network `rsv_network`.

### Deployment Script
`deploy.sh` is a manual deployment helper that:
1. Requires `.env` to exist.
2. Runs `docker compose -f docker-compose.prod.yml pull app`.
3. Starts containers with `up -d --remove-orphans`.
4. Waits 5 seconds, then caches config/routes/views and runs `storage:link`.

### CI/CD (GitHub Actions)
`.github/workflows/ci-cd.yml` defines three jobs:

1. **test** (runs on push/PR/dispatch):
   - Sets up PHP 8.4 and Node.js 22.
   - Caches Composer deps keyed on `composer.lock`.
   - Runs `composer install`, `npm ci`, `npm run build`.
   - Enforces code style via `vendor/bin/pint --test` (fails the job if style is off).
   - Generates `.env` + `APP_KEY`, then runs `php artisan test --compact` against SQLite in-memory (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`).

2. **build-and-push** (only on non-PR pushes):
   - Uses `docker/setup-buildx-action@v3`.
   - Logs in to GHCR via `docker/login-action@v3`.
   - Tags images as `latest` (master only), short SHA, and tag ref.
   - Builds `Dockerfile.prod` with GitHub Actions cache (`type=gha`).

3. **deploy** (only on `refs/heads/master`):
   - Conditionally gated by presence of `secrets.SSH_HOST`.
   - SSHes into the server (`appleboy/ssh-action@v1.2.0`) and runs `docker compose -f docker-compose.prod.yml pull app && up -d --remove-orphans`, followed by `config:cache`, `route:cache`, `view:cache`.

## Architecture & Conventions

- Multi-stage Docker separates dependency installation, frontend asset compilation, and runtime — keeping the final image free of node/composer toolchains.
- Production runtime is FPM + Nginx + Supervisor (not `artisan serve`); development uses CLI + `artisan serve`.
- Frontend assets are built by Vite during the Docker build and baked into the image; there is no runtime asset rebuild step.
- Tests run against an in-memory SQLite database, so no external DB is needed in CI.
- Image tagging follows a triad: `latest` on master, SHA-based tags per commit, and tag-ref tags for versioned releases.
- Auto-deploy is SSH-driven to a fixed path `/opt/web/RSV_Helmet_Laravel` on the remote host.
- Environment variables are centralized through `docker-compose.prod.yml` with defaults and explicit `:?` error messages for mandatory secrets (`APP_KEY`, `DB_PASSWORD`).

## Constraints Enforced by the Build

- PHP version must be ≥ 8.3 (enforced by `composer.json` `require.php`).
- Code style must pass `pint --test` or CI fails (enforced in `.github/workflows/ci-cd.yml`).
- A `.env` file is required before running `deploy.sh` (script exits with error if missing).
- Production container requires `APP_KEY`, `DB_PASSWORD`, and `SSH_HOST` (for CI deploy) to be set — missing values abort at runtime or CI step respectively.
- Database migrations are expected to run inside the container (via `RUN_MIGRATIONS` env var consumed by the entrypoint); the compose prod file defaults it to `true`.
- Frontend build depends on Filament vendor assets being present (`COPY --from=composer-builder /app/vendor ./vendor` in the frontend stage), so Composer install must precede the Vite build.