---
kind: configuration_system
name: Laravel Configuration System — env-driven config files with environment-specific overrides
category: configuration_system
scope:
    - '**'
source_files:
    - .env.example
    - config/app.php
    - config/database.php
    - config/session.php
    - config/logging.php
    - config/services.php
    - config/cache.php
    - config/queue.php
    - config/mail.php
    - config/filesystems.php
    - bootstrap/providers.php
    - app/Providers/AppServiceProvider.php
---

## What system/approach is used

The application uses **Laravel's built-in configuration system** exclusively: PHP array files under `config/` that are populated via `env()` calls, with a `.env.example` template for environment variables. There is no custom configuration loader, no YAML/TOML parser, no feature-flag library, and no runtime configuration registry beyond Laravel's `Config` facade. Filament admin panel settings are registered through its own provider (`App\Providers\Filament\AdminPanelProvider`) rather than a shared config layer.

## Key files and packages

- `config/app.php` — app name, env, debug, URL, timezone, locale, encryption key, maintenance mode driver/store
- `config/database.php` — default connection + sqlite/mysql/mariadb/pgsql/sqlsrv connections, Redis client, per-connection options
- `config/session.php` — session driver (database), lifetime, cookie attributes, serialization
- `config/logging.php` — Monolog channels (stack/single/daily/monthly/slack/papertrail/stderr/syslog/errorlog/null/emergency)
- `config/cache.php`, `config/queue.php`, `config/mail.php`, `config/filesystems.php`, `config/auth.php` — framework services
- `config/services.php` — third-party credentials (postmark, resend, ses, slack) plus a project-specific `external_barang` section
- `.env.example` — master list of all required/optional env vars
- `bootstrap/providers.php` — registers `AppServiceProvider` and `AdminPanelProvider`
- `app/Providers/AppServiceProvider.php` — bootstraps Filament table date formats; no config loading here
- `app/Providers/Filament/AdminPanelProvider.php` — Filament admin panel registration

## Architecture and conventions

1. **One config file per subsystem.** Each framework service gets its own file in `config/` (app, database, session, logging, cache, queue, mail, filesystems, auth). No monolithic config file.

2. **All values come from `env()`.** Every entry in every config file reads from an environment variable via `env('KEY', 'default')`. Defaults are provided inline so the app can start without a `.env` file (e.g., `APP_ENV=production`, `DB_CONNECTION=sqlite`).

3. **Environment variables are declared centrally in `.env.example`.** This file documents every supported variable with sensible defaults for local development:
   - App identity: `APP_NAME="RSV Helmet"`, `APP_URL=http://localhost:8001`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`
   - Database: `DB_CONNECTION=mysql`, host/port/database/credentials
   - Sessions: `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_ENCRYPT=false`
   - Logging: `LOG_CHANNEL=stack`, `LOG_STACK=single`, `LOG_LEVEL=debug`
   - Cache/Redis: `CACHE_STORE=database`, `REDIS_CLIENT=phpredis`
   - Mail: `MAIL_MAILER=log` (development SMTP on port 2525)
   - AWS/S3: access keys, region, bucket, path-style endpoint
   - External integration: `EXTERNAL_BARANG_API_URL=http://host.docker.internal:8000`

4. **Third-party and project-specific integrations live in `config/services.php`.** The `external_barang` section defines `base_url`, `timeout`, `excluded_statuses`, and `default_warehouse_id` — consumed by `Services/ExternalBarangApiService.php` and `Services/ExternalBarangSyncService.php` via `config('services.external_barang.*')`. This is the only place where non-framework configuration lives outside the standard Laravel config files.

5. **No runtime configuration mutation.** `AppServiceProvider::boot()` only configures Filament table display formats; it does not read or mutate application config. All configuration is resolved once at bootstrap from `config/` + `.env`.

6. **Secrets are treated as environment variables.** `APP_KEY`, `DB_PASSWORD`, AWS keys, API tokens — none are committed. The `.env` file itself is gitignored; only `.env.example` is tracked.

7. **Dockerized deployment uses container env injection.** The `.env.example` contains Docker Compose defaults (e.g., `DB_HOST=db`, `DB_ROOT_PASSWORD=rootpassword`), indicating production runs via `docker-compose.prod.yml` / `Dockerfile.prod` with environment variables supplied at container runtime rather than baked into images.

## Conventions and constraints

- **Convention:** New application-wide settings should be added as an `env()` call in the appropriate `config/*.php` file, with a matching variable documented in `.env.example` with a safe default. This is enforced by the fact that every value in every config file is pulled from `env()` — there is no hard-coded constant alternative.
- **Convention:** Third-party service credentials go in `config/services.php` under a descriptive key, and project-specific service endpoints (like `external_barang`) follow the same pattern. Consumers access them via `config('services.<key>.<field>')`.
- **Constraint:** `APP_KEY` is required by Laravel's encryption services and must be generated before deployment (the `.env.example` leaves it blank, relying on `php artisan key:generate`).
- **Constraint:** Session storage defaults to `database` driver with `SESSION_LIFETIME=120` minutes; changing drivers requires the corresponding schema (sessions table) to exist.
- **Constraint:** Logging defaults to a `stack` channel composed of the comma-separated `LOG_STACK` env var (default `single`), writing to `storage/logs/laravel.log`; deprecations are silenced via `LOG_DEPRECATIONS_CHANNEL=null`.
- **Constraint:** The external barang integration is gated by `EXTERNAL_BARANG_API_URL`; if unset, consumers fall back to `http://host.docker.internal:8000` (a Docker-host-only address), making this integration effectively disabled outside Docker networking.
- **Constraint:** Maintenance mode defaults to `file` driver with `store=database`; both `APP_MAINTENANCE_DRIVER` and `APP_MAINTENANCE_STORE` must be set together for multi-machine deployments using a shared store.