---
kind: build_system
name: Build, Containerization & CI/CD Pipeline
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
    - vite.config.js
    - composer.json
    - deploy.sh
    - docker/production/nginx.conf
    - docker/production/php.ini
    - docker/production/supervisord.conf
    - docker/production/entrypoint.sh
---

## Build System Overview

This Laravel 13 / Filament v5 application uses a multi-stage Docker build driven by GitHub Actions. The pipeline compiles PHP dependencies via Composer, builds frontend assets with Vite (Tailwind CSS), runs PHPUnit tests and Laravel Pint style checks, then publishes the resulting image to GitHub Container Registry (GHCR) and optionally deploys it to a remote server over SSH.

## Key Files

- `Dockerfile` — development container (PHP 8.4 CLI + `php artisan serve`, port 8000).
- `Dockerfile.prod` — three-stage production build: Composer install → Node/Vite asset build → PHP-FPM + Nginx + Supervisor runtime.
- `docker-compose.yml` — local dev stack (`app` + MariaDB 11 on port 3308, host user mapping for writable volumes).
- `docker-compose.prod.yml` — production stack with named volumes (`rsv_helmet_db_data`, `app_storage`, `app_logs`) and bridge network `rsv_network`.
- `.github/workflows/ci-cd.yml` — GitHub Actions workflow (test → build-and-push → deploy).
- `package.json` — Vite/Tailwind scripts (`npm run build`, `npm run dev`).
- `vite.config.js` — inputs `resources/css/app.css`, `resources/css/filament/admin/theme.css`, `resources/js/app.js`; serves on port 5174; excludes `storage/framework/views/**` from watch.
- `composer.json` — defines `setup`, `dev`, `test` scripts; `post-autoload-dump` runs `filament:upgrade`; `post-update-cmd` publishes Laravel assets.
- `deploy.sh` — manual deployment helper that pulls the GHCR image and caches config/routes/views.
- `docker/production/nginx.conf`, `php.ini`, `supervisord.conf`, `entrypoint.sh` — runtime configuration for the production image.

## Architecture & Conventions

### Multi-stage Docker build (`Dockerfile.prod`)

1. **Stage `composer-builder`** (`composer:2`): installs only production deps (`--no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-reqs`).
2. **Stage `frontend-builder`** (`node:22-alpine`): runs `npm ci`, then copies vendor from stage 1 (Filament theme needs vendor CSS/views) plus `vite.config.js`, `resources/`, and `app/`, then runs `npm run build`.
3. **Stage `production`** (`php:8.4-fpm-alpine`): installs Nginx, Supervisor, MySQL client, and PHP extensions (`pdo_mysql`, `bcmath`, `gd`, `intl`, `zip`, `opcache`, `pcntl`); copies app source, vendor, and compiled assets into `/var/www/html`; sets ownership to `www-data` and grants `775` on `storage/` and `bootstrap/cache/`.

The entrypoint is `/usr/local/bin/entrypoint.sh` and the process manager is Supervisor running Nginx + PHP-FPM on port 80.

### Local development (`docker-compose.yml`)

- `app` service builds from root `Dockerfile`, exposes port 8001→8000, mounts the working tree as a volume so changes are live-reloaded.
- `db` service uses `mariadb:11` with a healthcheck (`healthcheck.sh --connect --innodb_initialized`) and persists data in the `db-data` volume.
- Host user UID/GID is passed through so files written inside the container remain editable on the host without `sudo`.

### Frontend build

- Built with Vite 8 + Tailwind CSS 4 via `laravel-vite-plugin`.
- Font loading uses `@tailwindcss/vite`'s `bunny('Instrument Sans', { weights: [400, 500, 600] })`.
- Dev server runs on port 5174 with `strictPort: true`.

### CI/CD pipeline (`.github/workflows/ci-cd.yml`)

Three jobs chained by `needs`:

1. **`test`** — Ubuntu runner, PHP 8.4 + Node 22, caches Composer and npm directories. Runs `vendor/bin/pint --test`, then `php artisan test` against an in-memory SQLite database (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`).
2. **`build-and-push`** — runs only on non-Pull Requests. Uses `docker/setup-buildx-action`, logs into GHCR via `docker/login-action`, extracts metadata with `docker/metadata-action` (tags: `latest` on `refs/heads/master`, short SHA, tag ref), then `docker/build-push-action` pushes `Dockerfile.prod` with GHA cache (`type=gha`).
3. **`deploy`** — runs only on pushes to `master` (not PRs). Conditionally enabled if `secrets.SSH_HOST` exists; otherwise prints a skip message. Connects via `appleboy/ssh-action` to the target server at `/opt/web/RSV_Helmet_Laravel`, pulls the latest image, brings up the compose stack, and runs `config:cache`, `route:cache`, `view:cache`.

Tagging policy: `latest` is applied only when `github.ref == 'refs/heads/master'`; tagged releases (`v*.*.*`) get their own ref tag; every commit gets a short SHA tag.

### Runtime conventions

- Production environment variables are all sourced from the compose file's `${VAR:-default}` syntax; required secrets use `${VAR:?message}` (e.g. `APP_KEY`, `DB_PASSWORD`).
- Timezone defaults to `Asia/Jakarta` across containers.
- Database connection uses MariaDB 11 with `utf8mb4_unicode_ci` collation and `+07:00` default timezone.
- Session, cache, and queue drivers default to `database` in prod compose.
- `RUN_MIGRATIONS` env var controls whether migrations run at startup (via the entrypoint script).

## Conventions & Constraints

- **PHP version**: pinned to `^8.3` in `composer.json` and built with PHP 8.4 in both CI and Docker images.
- **Node version**: pinned to 22 in CI (`actions/setup-node@v4` with `node-version: 22`) and used in the frontend builder stage.
- **Dependency locking**: `composer.lock` and `package-lock.json` are committed; CI uses `composer install --prefer-dist --no-interaction --no-progress` and `npm ci` for reproducible installs.
- **Code quality gate**: `vendor/bin/pint --test` fails the CI job before tests run.
- **Test isolation**: tests run against an in-memory SQLite database (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) — no external DB needed for CI.
- **Asset build dependency**: the production image requires frontend assets to be built before copying them (`COPY --from=frontend-builder /app/public/build ./public/build`); skipping this step leaves the app without compiled JS/CSS.
- **Composer dev deps excluded from production**: `--no-dev` in the Composer stage ensures dev-only packages (Pint, Pail, Mockery, PHPUnit) are not present in the final image.
- **File permissions**: the production image explicitly chowns `/var/www/html` to `www-data` and grants `775` on `storage/` and `bootstrap/cache/`.
- **Nginx temp directory fix**: the image creates `/var/lib/nginx/tmp/client_body` owned by `www-data` because Alpine ships `/var/lib/nginx` owned by `nginx`, which blocks request-body temp files (documented in a comment in `Dockerfile.prod`).
- **Deployment script contract**: `deploy.sh` expects `.env` to exist before pulling images and always runs `config:cache`, `route:cache`, `view:cache`, and `storage:link` after bringing containers up.
- **Local dev port**: the dev container exposes port 8000 internally and maps host port 8001; the empty `8000` file at repo root appears to be a placeholder or port marker.