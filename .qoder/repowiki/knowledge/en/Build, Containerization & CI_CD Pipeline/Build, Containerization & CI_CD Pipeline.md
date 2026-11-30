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

This Laravel + Filament application uses a multi-stage Docker build pipeline driven by GitHub Actions. The build chain is: Composer (PHP deps) → Vite (Node.js frontend assets) → PHP-FPM/Nginx runtime container.

### Tools & Frameworks
- **PHP**: 8.4 (runtime), ^8.3 (requirement in `composer.json`).
- **Composer** 2 for PHP dependency management (`composer.json`, `composer.lock`).
- **Vite 8** with `laravel-vite-plugin` and Tailwind CSS v4 for asset compilation (`vite.config.js`, `package.json`).
- **Docker** multi-stage builds via `Dockerfile.prod`; development image via root `Dockerfile`.
- **docker-compose** for local dev (`docker-compose.yml`) and production (`docker-compose.prod.yml`).
- **GitHub Actions** CI/CD (`.github/workflows/ci-cd.yml`) running on `ubuntu-latest`.
- **PHPUnit 12** for tests; **Laravel Pint** for code style checks.
- **Supervisor** + **Nginx** inside the production container to run PHP-FPM and queue workers.

### Key Files
- `Dockerfile` — development image (PHP 8.4-cli, `php artisan serve`).
- `Dockerfile.prod` — three-stage production image (composer-builder → frontend-builder → php-fpm+nginx).
- `docker-compose.yml` — local dev stack (app + MariaDB 11, host volume mount, user UID/GID passthrough).
- `docker-compose.prod.yml` — production stack pulling prebuilt image from GHCR.
- `.github/workflows/ci-cd.yml` — test → build/push → deploy pipeline.
- `package.json` — Vite scripts (`build`, `dev`).
- `vite.config.js` — inputs: `resources/css/app.css`, `resources/css/filament/admin/theme.css`, `resources/js/app.js`.
- `composer.json` — scripts: `setup`, `dev`, `test`, plus post-install hooks for package discovery and Filament upgrade.
- `deploy.sh` — manual server deployment script mirroring the CI deploy steps.
- `docker/production/` — `nginx.conf`, `php.ini`, `supervisord.conf`, `entrypoint.sh`.

### Multi-Stage Production Build (`Dockerfile.prod`)
1. **Stage 1 — composer-builder**: installs PHP deps with `--no-dev --no-scripts --optimize-autoloader --ignore-platform-reqs`.
2. **Stage 2 — frontend-builder**: Node 22 Alpine, runs `npm ci` then `npm run build`; copies vendor dir so Filament's custom theme can resolve its CSS/views during build.
3. **Stage 3 — production runtime**: PHP 8.4-fpm-alpine + nginx + supervisor. Copies app source, vendor from stage 1, compiled assets from stage 2 into `/var/www/html`. Sets ownership to `www-data` and grants write permissions to `storage/` and `bootstrap/cache/`.

Entrypoint is `entrypoint.sh`, CMD is `supervisord -c /etc/supervisor/conf.d/supervisord.conf`, exposing port 80.

### Development Image (`Dockerfile`)
A minimal PHP 8.4-cli image that exposes port 8000 and defaults to `php artisan serve --host=0.0.0.0 --port=8000`. Intended for interactive/local use rather than production.

### Local Development (`docker-compose.yml`)
- App service maps host directory `.` → `/var/www/html` (bind mount) so changes are live.
- Runs as host user `${UID:-1000}:${GID:-1000}` so generated files retain host ownership.
- Exposes `8001:8000`.
- Depends on MariaDB 11 with healthcheck using `healthcheck.sh --connect --innodb_initialized`.
- DB data persisted in named volume `db-data`.

### Production Compose (`docker-compose.prod.yml`)
- Pulls image `${IMAGE_NAME:-ghcr.io/dikksap/laravel_rsvhelmet:latest}`.
- Environment variables for all Laravel settings (`APP_*`, `DB_*`, `LOG_*`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`).
- `RUN_MIGRATIONS` env var controls whether migrations run at startup (via entrypoint logic).
- Persistent volumes: `app_storage` (`storage/app/public`), `app_logs` (`storage/logs`), `db_data`.
- Custom network `rsv_network` bridges app and db services.

### CI/CD Pipeline (`.github/workflows/ci-cd.yml`)
Three jobs:
1. **test** — runs on every push/PR to `master`:
   - Sets up PHP 8.4 + Node 22.
   - Caches Composer deps keyed on `composer.lock`.
   - Installs deps, runs `npm ci && npm run build`.
   - Runs `vendor/bin/pint --test` (code style gate).
   - Copies `.env.example` to `.env`, generates key, runs `php artisan test --compact` against SQLite in-memory DB (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`).
2. **build-and-push** — runs only on non-PR pushes:
   - Uses `docker/setup-buildx-action@v3`.
   - Logs into GHCR via `docker/login-action@v3`.
   - Tags: `latest` (only on `refs/heads/master`), short SHA, and git tag ref.
   - Builds with `./Dockerfile.prod`, pushes to `ghcr.io/dikksap/laravel_rsvhelmet`, caches layers via GHA cache.
3. **deploy** — auto-deploys only on `refs/heads/master` pushes:
   - SSHes to remote server using secrets (`SSH_HOST`, `SSH_USER`, `SSH_KEY`, optional `SSH_PORT`).
   - Executes: `docker compose pull app`, `docker compose up -d --remove-orphans`, then caches config/routes/views via `php artisan config:cache | route:cache | view:cache`.

### Versioning Strategy
- Docker images tagged by:
  - `latest` when pushing directly to `refs/heads/master`.
  - Short commit SHA for any other branch/tag push.
  - Git tag ref when pushing a `v*.*.*` tag.
- No semantic version manifest file exists in the repo; versioning is derived from git tags consumed by `docker/metadata-action`.

### Deployment Scripts
- `deploy.sh` mirrors the CI deploy job: pulls latest image, starts containers, waits 5 seconds, then runs `config:cache`, `route:cache`, `view:cache`, and `storage:link`.
- Requires `.env` to exist before running.

### Conventions Observed
- Frontend assets are always built via Vite; both CI and production images run `npm run build`.
- Composer install in CI omits `--no-dev` (development dependencies are installed for tests), while production build uses `--no-dev`.
- Tests run against an in-memory SQLite database regardless of the configured MySQL/MariaDB connection.
- Code style is enforced via Laravel Pint (`vendor/bin/pint --test`) as a CI gate.
- Production containers run under user `www-data`; storage and cache directories are explicitly chowned/chmod'd in the image build.
- MariaDB is used consistently across dev and prod compose files (image `mariadb:11`).
- Timezone is set to `Asia/Jakarta` (`TZ=Asia/Jakarta`) across all environments.