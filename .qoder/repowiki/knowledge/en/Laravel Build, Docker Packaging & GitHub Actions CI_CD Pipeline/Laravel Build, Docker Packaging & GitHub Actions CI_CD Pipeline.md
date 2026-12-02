---
kind: build_system
name: Laravel Build, Docker Packaging & GitHub Actions CI/CD Pipeline
category: build_system
scope:
    - '**'
source_files:
    - composer.json
    - package.json
    - vite.config.js
    - Dockerfile
    - Dockerfile.prod
    - docker-compose.yml
    - docker-compose.prod.yml
    - docker/production/entrypoint.sh
    - docker/production/supervisord.conf
    - .github/workflows/ci-cd.yml
    - deploy.sh
    - docs/DEPLOYMENT.md
---

## Approach

The project is a Laravel 13 / PHP 8.4 application built with Composer (PHP) and Vite + Tailwind CSS (Node). There is no Makefile; the build surface consists of `composer.json` scripts, `package.json` scripts, two Dockerfiles (`Dockerfile` for local dev, `Dockerfile.prod` for production), two docker-compose files (`docker-compose.yml`, `docker-compose.prod.yml`), a shell helper `deploy.sh`, and a GitHub Actions workflow `.github/workflows/ci-cd.yml`. Frontend assets are compiled by Vite into `public/build`; PHP dependencies are installed via Composer into `vendor`.

## Key Files

- `composer.json` — PHP dependency manifest, autoload PSR-4 mappings, and Composer scripts: `setup`, `dev`, `test`, `post-autoload-dump`, `post-update-cmd`, `post-root-package-install`, `post-create-project-cmd`, `pre-package-uninstall`.
- `package.json` — Node manifest with `build` (`vite build`) and `dev` (`vite`) scripts; dev deps include `vite`, `laravel-vite-plugin`, `tailwindcss`, `@tailwindcss/vite`, `concurrently`.
- `vite.config.js` — Vite entry points `resources/css/app.css`, `resources/css/filament/admin/theme.css`, `resources/js/app.js`; uses `laravel-vite-plugin` with font bundling via `bunny('Instrument Sans', ...)`; dev server on port `5174` with `strictPort: true` and ignores `storage/framework/views`.
- `Dockerfile` — Local dev image based on `php:8.4-cli`, installs GD/bcmath/intl/zip/opcache/pcntl extensions, exposes `8000`, runs `php artisan serve --host=0.0.0.0 --port=8000`.
- `Dockerfile.prod` — Multi-stage build:
  - Stage `composer-builder`: `composer install --no-dev --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-reqs`.
  - Stage `frontend-builder`: `npm ci`, then `npm run build`; copies `vendor`, `vite.config.js`, `resources`, `app` so Filament theme can resolve vendor CSS and views.
  - Stage `production`: `php:8.4-fpm-alpine` with nginx + supervisor + PHP extensions; copies source, `vendor`, and compiled `public/build`; sets ownership to `www-data` and permissions `775` on `storage` and `bootstrap/cache`.
- `docker-compose.yml` — Local compose: builds from `.`, mounts source volume, maps `8001:8000`, depends on `db` (MariaDB 11) with healthcheck.
- `docker-compose.prod.yml` — Production compose using prebuilt image `${IMAGE_NAME:-ghcr.io/dikksap/laravel_rsvhelmet:latest}`, binds `APP_PORT:80`, persists `app_storage` and `app_logs` volumes, defines `rsv_network`, passes `RUN_MIGRATIONS` env var.
- `docker/production/entrypoint.sh` — Container bootstrap: creates cache/session/view/log dirs, fixes `www-data` ownership, recreates dangling `public/storage` symlink, polls DB connection up to 30×2s, runs `migrate --force --no-interaction` when `RUN_MIGRATIONS=true`, then caches config/route/view and runs `filament:upgrade` before exec-ing supervisor.
- `docker/production/supervisord.conf` — Runs three programs: `php-fpm` (priority 10), `nginx` (priority 20), `queue-worker` running `php artisan queue:work --sleep=3 --tries=3 --max-time=3600` as `www-data` (priority 30).
- `docker/production/nginx.conf` and `php.ini` — Copied into the production image at `/etc/nginx/nginx.conf` and `/usr/local/etc/php/conf.d/99-production.ini`.
- `.github/workflows/ci-cd.yml` — Three jobs: `test`, `build-and-push`, `deploy`.
- `deploy.sh` — Server-side helper that pulls the image, starts containers, waits, then runs `config:cache`, `route:cache`, `view:cache`, `storage:link`.
- `docs/DEPLOYMENT.md` — Documents architecture, GHCR registry URL, CI flow, package visibility settings, and server setup at `/opt/web/RSV_Helmet_Laravel`.

## Architecture and Conventions

**Multi-stage Docker build.** `Dockerfile.prod` separates Composer install, Node asset build, and runtime into distinct stages and only the final stage ships source code plus the already-built `public/build` and `vendor` directories. This keeps the runtime image small and reproducible.

**Two images, one compose per environment.** `Dockerfile` + `docker-compose.yml` target local development (bind-mount source, PHP CLI serve on 8000); `Dockerfile.prod` + `docker-compose.prod.yml` target production (Nginx + PHP-FPM + Supervisor on port 80, exposed as `APP_PORT`).

**Supervisor orchestrates all processes in one container.** Nginx, PHP-FPM, and the queue worker run under supervisord; the queue worker is configured with `--sleep=3 --tries=3 --max-time=3600` and logs to `storage/logs/worker.log`.

**Entrypoint bootstraps runtime state.** The entrypoint script owns storage/cache dirs, ensures the `public/storage` symlink exists, conditionally migrates the database, and always pre-caches config/routes/views before handing control to supervisord.

**CI/CD pipeline.** `.github/workflows/ci-cd.yml` triggers on push/PR to `master` and on `v*.*.*` tags. The `test` job sets up PHP 8.4 and Node 22, caches Composer/NPM artifacts, runs `composer install`, `npm ci && npm run build`, `vendor/bin/pint --test`, then `php artisan test` against an in-memory SQLite database. The `build-and-push` job (skipped for PRs) uses `docker/setup-buildx-action`, `docker/login-action`, `docker/metadata-action` (tags: `latest` on `refs/heads/master`, short SHA, tag ref), and `docker/build-push-action` with GHA cache. The `deploy` job (only on `refs/heads/master`, non-PR) SSHes into a host via `appleboy/ssh-action` and runs `docker compose -f docker-compose.prod.yml pull app`, `up -d --remove-orphans`, then `config:cache`, `route:cache`, `view:cache`.

**Versioning strategy.** Image tags come from `docker/metadata-action`: `latest` for pushes to `master`, short commit SHA for every push, and the git tag name for `v*.*.*` tags. No semantic version is encoded in the repository itself; versions are derived from git tags.

**Composer scripts as the single entry point for local setup.** `composer run setup` performs `composer install`, copies `.env.example`, `key:generate`, `migrate --force`, `npm install --ignore-scripts`, and `npm run build`. `composer run dev` delegates to `artisan dev`. `composer run test` clears config then runs tests.

## Conventions and Constraints

- **PHP runtime**: `php:8.4-fpm-alpine` in production, `php:8.4-cli` in dev; required extensions (`pdo_mysql`, `bcmath`, `gd`, `intl`, `zip`, `opcache`, `pcntl`) are installed identically in both Dockerfiles via `docker-php-ext-configure gd --with-freetype --with-jpeg` followed by `docker-php-ext-install`.
- **Frontend build**: Assets are built with `npm run build` (Vite) and must be present at `public/build` in the production image; the Node stage copies `vendor` and `app` because Filament's custom theme needs vendor CSS and view templates during the build.
- **File ownership**: In `Dockerfile.prod` and `entrypoint.sh`, `storage` and `bootstrap/cache` are owned by `www-data` with mode `775`; nginx temp/body dirs are chowned to `www-data` because Alpine ships them owned by `nginx`.
- **Environment variables**: `docker-compose.prod.yml` requires `APP_KEY`, `DB_PASSWORD`, and `DB_HOST=db`; optional toggles include `APP_PORT`, `DB_PORT`, `RUN_MIGRATIONS` (default `true`), `LOG_LEVEL`, `APP_TIMEZONE`, `EXTERNAL_BARANG_API_URL`.
- **Database**: MariaDB 11 with `utf8mb4_unicode_ci` collation and `+07:00` timezone; healthcheck uses `healthcheck.sh --connect --innodb_initialized`.
- **Caching convention**: After deployment, `config:cache`, `route:cache`, and `view:cache` are always run (both in `entrypoint.sh` and in the CI deploy step).
- **Lint gate**: `vendor/bin/pint --test` is a hard failure in CI before tests run.
- **Test database**: All PHPUnit tests run against `DB_CONNECTION=sqlite` with `DB_DATABASE=:memory:`.
- **Registry**: Images are published to `ghcr.io/dikksap/laravel_rsvhelmet`; `docs/DEPLOYMENT.md` documents that the package visibility must be set to Public for unauthenticated `docker pull`.
- **Deployment location**: Server-side deployment assumes the app lives at `/opt/web/RSV_Helmet_Laravel` and uses `docker-compose.prod.yml` plus a `.env` file.
- **No Makefile or equivalent**: All orchestration is expressed through Composer scripts, npm scripts, Dockerfiles, docker-compose, and the GitHub Actions workflow.