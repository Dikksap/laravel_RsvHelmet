---
kind: build_system
name: Laravel Build, Docker & CI/CD Pipeline
category: build_system
scope:
    - '**'
source_files:
    - Dockerfile
    - Dockerfile.prod
    - docker-compose.yml
    - docker-compose.prod.yml
    - .github/workflows/ci-cd.yml
    - composer.json
    - package.json
    - vite.config.js
    - phpunit.xml
    - deploy.sh
---

## Overview

The project is a Laravel 13 application built with a multi-stage Docker pipeline, Vite for frontend asset compilation, and GitHub Actions for CI/CD. There are no Makefiles; build orchestration lives in `Dockerfile`, `Dockerfile.prod`, `docker-compose.yml`, `docker-compose.prod.yml`, `composer.json` scripts, `package.json` scripts, and `.github/workflows/ci-cd.yml`.

## Toolchain

- **PHP**: `^8.3` required (`composer.json`), runtime `php:8.4-fpm-alpine` (production) / `php:8.4-cli` (dev).
- **Composer**: `composer:2` image used as a dedicated build stage; dependencies installed with `--no-dev --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-reqs`.
- **Node.js**: `node:22-alpine` for the frontend build stage; `vite ^8.0.0` with `laravel-vite-plugin ^3.1` and `@tailwindcss/vite ^4.0.0`.
- **Nginx + PHP-FPM + Supervisor**: production container runs Nginx on port 80, PHP-FPM, and Supervisor to manage worker processes.
- **Database**: MariaDB 11 (`mariadb:11`) in both dev and prod compose files.
- **Testing**: PHPUnit 12 (`phpunit/phpunit ^12.5.12`) configured via `phpunit.xml`; tests run against an in-memory SQLite database.
- **Linting**: Laravel Pint (`laravel/pint ^1.27`) — enforced in CI via `vendor/bin/pint --test`.
- **Container registry**: GitHub Container Registry (`ghcr.io/dikksap/laravel_rsvhelmet`).

## Key Files

- `Dockerfile` — development image: `php:8.4-cli` with `artisan serve` on port 8000.
- `Dockerfile.prod` — three-stage production build:
  1. `composer-builder`: installs only production Composer deps.
  2. `frontend-builder`: Node 22 builds Vite assets; requires `vendor` from stage 1 because Filament's custom theme depends on vendor CSS and view templates.
  3. `production`: `php:8.4-fpm-alpine` + nginx + supervisor + php extensions (`pdo_mysql`, `bcmath`, `gd`, `intl`, `zip`, `opcache`, `pcntl`).
- `docker/production/nginx.conf`, `php.ini`, `supervisord.conf`, `entrypoint.sh` — runtime configuration copied into the production image.
- `docker-compose.yml` — local dev stack (`app` + `db` with healthcheck); app user mapped to host UID/GID so mounted volumes stay writable.
- `docker-compose.prod.yml` — production stack using prebuilt images from GHCR; exposes environment variables for `APP_KEY`, `DB_PASSWORD`, etc., with `?` syntax that fails fast if unset.
- `.github/workflows/ci-cd.yml` — three jobs: `test`, `build-and-push`, `deploy`.
- `composer.json` scripts: `setup`, `dev`, `test`, plus `post-autoload-dump`, `post-update-cmd`, `post-root-package-install`, `post-create-project-cmd` hooks.
- `package.json` scripts: `build` (`vite build`) and `dev` (`vite`).
- `vite.config.js` — inputs: `resources/css/app.css`, `resources/css/filament/admin/theme.css`, `resources/js/app.js`; dev server on port 5174.
- `phpunit.xml` — Unit + Feature suites, source include `app`, in-memory SQLite DB.
- `deploy.sh` — manual deployment script mirroring the CI deploy steps.

## Architecture & Conventions

### Multi-stage Docker build
Production images are built in isolated stages so the final image contains only compiled assets and production dependencies. The frontend build stage explicitly copies `vendor` from the Composer stage because Filament's theme compilation needs it.

### Asset pipeline
Frontend assets are compiled by Vite during the Docker build (`npm run build`) and copied into `public/build`. In CI, assets are also built locally before running tests so the test environment has compiled assets available.

### Environment-driven config
Both compose files rely heavily on environment variables with defaults and mandatory-value checks (`${VAR:?message}`). Production env includes `RUN_MIGRATIONS`, `LOG_LEVEL`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.

### Caching strategy
- Composer cache directory is cached across CI runs via `actions/cache` keyed on `composer.lock`.
- Docker layer caching uses `type=gha` (GitHub Actions cache) for build stages.
- Post-deploy caches are warmed: `config:cache`, `route:cache`, `view:cache`.

### Test environment
Tests use SQLite in-memory (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) so no external DB is needed in CI. `BCRYPT_ROUNDS=4` speeds up hashing in tests.

### Versioning & tagging
Tags are derived by `docker/metadata-action`: `latest` (only on `refs/heads/master`), short SHA, and git tag ref. Push is gated behind `if: github.event_name != 'pull_request'`.

## Conventions & Constraints

- **PHP version**: `^8.3` in `composer.json` and `8.4` in CI/setup-php — the two must stay aligned.
- **CI gate**: The `build-and-push` job requires `needs: test`, so a failing test suite blocks image publication.
- **Push restriction**: Image push only runs when `github.event_name != 'pull_request'`.
- **Deploy restriction**: Auto-deploy only runs on `refs/heads/master` and not from PRs.
- **SSH deploy gating**: The deploy step checks for `secrets.SSH_HOST`; if absent, it prints a message and skips the SSH deploy rather than failing.
- **Mandatory env vars**: `docker-compose.prod.yml` uses `${VAR:?message}` for `APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, causing `docker compose up` to fail loudly if they are missing.
- **Dev volume ownership**: `docker-compose.yml` sets `user: "${UID:-1000}:${GID:-1000}"` so files written inside the container match the host user.
- **Storage permissions**: `Dockerfile.prod` runs `chown -R www-data:www-data /var/www/html && chmod -R 775 storage bootstrap/cache`.
- **Nginx tmp dir fix**: `Dockerfile.prod` creates `/var/lib/nginx/tmp/client_body` and chowns it to `www-data` to work around Alpine's default `nginx` user ownership.
- **Pint enforcement**: CI runs `vendor/bin/pint --test`; any style violation fails the build.
- **Post-autoload hooks**: `filament:upgrade` runs automatically after `composer install`/`update` via `post-autoload-dump`.
- **Setup script**: `composer setup` performs a full bootstrap: install deps, copy `.env.example`, generate key, migrate, npm install, and build assets.