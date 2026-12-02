---
kind: build_system
name: Laravel Build & Deployment Pipeline (Docker, Vite, GitHub Actions)
category: build_system
scope:
    - '**'
source_files:
    - Dockerfile
    - Dockerfile.prod
    - docker-compose.yml
    - docker-compose.prod.yml
    - .github/workflows/ci-cd.yml
    - package.json
    - composer.json
    - vite.config.js
    - deploy.sh
    - docker/production/nginx.conf
    - docker/production/php.ini
    - docker/production/supervisord.conf
    - docker/production/entrypoint.sh
---

## Overview

The project is a Laravel 13 / PHP 8.4 application built with a multi-stage Docker pipeline, Vite for frontend asset compilation, and GitHub Actions for CI/CD. There is no Makefile; orchestration lives in `docker-compose.yml` (development) and `docker-compose.prod.yml` (production), with `deploy.sh` as the manual deployment entry point.

## Build Tools & Versions

- **PHP**: 8.4 (CLI for dev, FPM-Alpine for production)
- **Node.js**: 22 (Alpine image used in build stage)
- **Composer**: 2 (separate builder stage)
- **Vite** 8 + Tailwind CSS 4 (`@tailwindcss/vite`) — assets are compiled via `npm run build`
- **MariaDB 11** as the database service
- **Nginx + Supervisor + PHP-FPM** in the production container

## Key Files

- `Dockerfile` — development image: PHP 8.4 CLI, exposes port 8000, runs `php artisan serve`
- `Dockerfile.prod` — multi-stage production image:
  - Stage 1 (`composer-builder`): installs Composer deps with `--no-dev --optimize-autoloader --no-scripts --ignore-platform-reqs`
  - Stage 2 (`frontend-builder`, Node 22 Alpine): runs `npm ci` then `npm run build`; copies vendor from stage 1 so Filament theme can resolve its CSS/views
  - Stage 3 (`production`): PHP 8.4 FPM Alpine + Nginx + Supervisor; copies app source, vendor, and compiled assets into `/var/www/html`
- `docker-compose.yml` — local dev: mounts source volume `.:/var/www/html`, runs as host UID/GID, depends on MariaDB with healthcheck
- `docker-compose.prod.yml` — production compose: pulls prebuilt image `${IMAGE_NAME:-ghcr.io/dikksap/laravel_rsvhelmet:latest}`, uses named volumes `app_storage`, `app_logs`, `db_data`, bridge network `rsv_network`
- `.github/workflows/ci-cd.yml` — three jobs: `test`, `build-and-push`, `deploy`
- `package.json` — scripts: `build` (`vite build`), `dev` (`vite`); dependencies pinned to Tailwind 4, Vite 8, laravel-vite-plugin 3
- `vite.config.js` — inputs: `resources/css/app.css`, `resources/css/filament/admin/theme.css`, `resources/js/app.js`; dev server on port 5174 with strictPort
- `composer.json` — `setup` script chains install → key:generate → migrate → npm install → npm run build; `post-autoload-dump` runs `filament:upgrade`; `post-update-cmd` publishes Laravel assets
- `deploy.sh` — manual deploy wrapper that pulls GHCR image, starts compose, then caches config/routes/views and creates storage link
- `docker/production/` — runtime configs: `nginx.conf`, `php.ini`, `supervisord.conf`, `entrypoint.sh`

## CI/CD Pipeline (`.github/workflows/ci-cd.yml`)

Three sequential jobs:

1. **test** (runs on every push/PR):
   - Sets up PHP 8.4 + Node 22
   - Caches Composer deps keyed by `composer.lock`
   - Runs `vendor/bin/pint --test` (code style gate)
   - Copies `.env.example` → `.env`, generates APP_KEY
   - Executes `php artisan test --compact` with SQLite in-memory DB (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`)

2. **build-and-push** (only on non-PR pushes):
   - Uses `docker/setup-buildx-action@v3`
   - Logs in to GHCR via `docker/login-action@v3` using `GITHUB_TOKEN`
   - Tags images with `latest` (master only), short SHA, and git tag via `docker/metadata-action@v5`
   - Builds `./Dockerfile.prod` with GitHub Actions cache (`type=gha,mode=max`)

3. **deploy** (only on `refs/heads/master`, not PRs):
   - Optional: skips if `SSH_HOST` secret is absent
   - SSHes into remote server (`appleboy/ssh-action@v1.2.0`), logs into GHCR, runs `docker compose -f docker-compose.prod.yml pull app && up -d --remove-orphans`
   - Post-deploy optimization: `config:cache`, `route:cache`, `view:cache`

## Image Tagging Strategy

Tags are derived from `docker/metadata-action`:
- `latest` — pushed only when `github.ref == refs/heads/master`
- Short commit SHA (e.g. `abc1234`)
- Git tag name (e.g. `v1.2.3`) when a `v*.*.*` tag is pushed

No semantic version bumping is automated in this repo; tags must be created manually.

## Conventions Observed

- Development and production use separate Dockerfiles; the dev image is minimal (CLI + `artisan serve`), while production uses a hardened multi-stage build.
- Frontend assets are always built during CI and baked into the production image — there is no runtime asset compilation on the target server.
- The production container runs three processes under Supervisor: Nginx, PHP-FPM, and a queue worker (implied by `supervisord.conf`).
- Database credentials and secrets are enforced at compose time via `${VAR:?error}` syntax in `docker-compose.prod.yml` (e.g. `APP_KEY`, `DB_PASSWORD`).
- Tests run against an in-memory SQLite database, so migrations do not need a real MySQL instance in CI.
- Code style is enforced via Laravel Pint (`vendor/bin/pint --test`) as a CI gate before tests run.
- The `setup` Composer script is the canonical one-command bootstrap: it handles Composer install, env setup, migration, and asset build.
- Storage and logs are persisted via named Docker volumes (`app_storage`, `app_logs`, `db_data`) in production; development uses bind mounts.
- The timezone is fixed to `Asia/Jakarta` across all environments (compose files, PHP ini).
- The `RUN_MIGRATIONS` environment variable is exposed in `docker-compose.prod.yml` but the actual migration step is performed post-deploy by the CI workflow's `php artisan config:cache/route:cache/view:cache` commands rather than inside the container entrypoint.