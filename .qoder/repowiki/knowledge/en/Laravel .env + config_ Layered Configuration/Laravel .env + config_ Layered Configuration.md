---
kind: configuration_system
name: Laravel .env + config/ Layered Configuration
category: configuration_system
scope:
    - '**'
source_files:
    - .env.example
    - config/app.php
    - config/database.php
    - config/services.php
    - config/logging.php
    - config/session.php
    - config/cache.php
    - config/queue.php
    - config/filesystems.php
    - config/mail.php
    - bootstrap/app.php
    - docker-compose.yml
    - docker-compose.prod.yml
    - Dockerfile.prod
    - composer.json
---

## Approach

The application uses Laravel's standard layered configuration system: runtime values come from `.env` (loaded via `Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables`) and are mapped into PHP arrays under `config/*.php`, which are then cached by `config:cache`. No custom configuration loader or third-party package is used — all settings flow through `env()` calls inside the framework's own config files.

## Key Files

- `.env.example` — source-of-truth for every required/optional env var, including app identity (`APP_NAME`, `APP_URL`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`), database (`DB_CONNECTION=mysql`, `DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE=rsv_helmet`, `DB_USERNAME=laravel`, `DB_PASSWORD=changeme`, `DB_ROOT_PASSWORD=rootpassword`), session/cache/queue/mail/redis/AWS, logging (`LOG_CHANNEL=stack`, `LOG_STACK=single`, `LOG_LEVEL=debug`), and the domain-specific `EXTERNAL_BARANG_API_URL`.
- `config/app.php` — maps `APP_*` env vars; sets default timezone to `Asia/Jakarta` with a comment explaining WIB (UTC+7) so displayed dates match local time.
- `config/database.php` — defines sqlite/mysql/mariadb/pgsql/sqlsrv connections plus Redis `default` and `cache` connections; defaults to sqlite when no DB env is set.
- `config/services.php` — third-party credentials (`postmark`, `resend`, `ses`, `slack`) plus a project-specific `external_barang` section (`base_url`, `timeout`, `excluded_statuses=['REGISTER']`, `default_warehouse_id`).
- `config/logging.php` — Monolog channels (`single`, `daily`, `monthly`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`) wired to `LOG_CHANNEL` / `LOG_STACK` / `LOG_LEVEL`.
- `config/session.php` — driver defaults to `database`; cookie name derived from `Str::slug(APP_NAME)`.
- `config/cache.php` — default store `database`; failover store falls back to `array`.
- `config/queue.php` — default connection `database`; failed jobs use `database-uuids`.
- `config/filesystems.php` — `local` disk at `storage/app/private`, `public` disk at `storage/app/public` with relative URL `/storage` (comment explains CORS issue with absolute URLs).
- `config/mail.php` — default mailer `log`; `from.name` reads `APP_NAME`.
- `bootstrap/app.php` — registers trust-proxies for Cloudflare Tunnel / reverse proxy, forwarding `X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Port` so Livewire/Filament generate HTTPS URLs behind TLS-terminating proxies.
- `docker-compose.yml` (dev) and `docker-compose.prod.yml` (prod) — inject env vars into containers; prod enforces `APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` via `${VAR:?...}` syntax.
- `Dockerfile.prod` — multi-stage build (Composer → Node/Vite → PHP-FPM+Nginx+Supervisor); copies `docker/production/nginx.conf`, `php.ini`, `supervisord.conf`, `entrypoint.sh`.
- `composer.json` scripts — `setup` copies `.env.example` to `.env`, runs `key:generate`, `migrate --force`, `npm install && npm run build`; `test` clears config cache before running PHPUnit.

## Architecture & Conventions

1. **Single source of truth**: `.env.example` documents every variable; production compose files override defaults with `${VAR:-default}` and require secrets with `${VAR:?message}`.
2. **Config files never hold raw secrets** — they only call `env('KEY', 'default')`. Secrets live in `.env` (or container env).
3. **Per-environment defaults**: dev `.env.example` uses `APP_DEBUG=true`, `LOG_LEVEL=debug`, `MAIL_MAILER=log`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`; prod compose overrides `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error`.
4. **Domain-specific external service config** is grouped under `config/services.php['external_barang']` rather than scattered across `.env` keys consumed directly by code.
5. **Proxy-aware request handling** is centralized in `bootstrap/app.php` via `$middleware->trustProxies(at: '*', headers: ...)`, documented as necessary because production is accessed through a Cloudflare Tunnel that terminates TLS.
6. **Filesystem URLs are intentionally relative** (`FILESYSTEM_PUBLIC_URL=/storage`) to avoid CORS mismatches between the page origin and uploaded image previews.
7. **Timezone and locale are fixed to Indonesia**: `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`, `TZ=Asia/Jakarta` in both dev and prod compose files.
8. **No feature-flag system** beyond `APP_ENV` / `APP_DEBUG`; runtime toggles are not present in this repo.
9. **Secrets are never committed**: `.env` is gitignored; `.env.example` contains placeholder values (`changeme`, `rootpassword`).

## Rules Enforced by the Code

- The production Docker Compose file requires `APP_KEY` and `DB_PASSWORD` to be set explicitly (`${APP_KEY:?APP_KEY wajib diset}`, `${DB_PASSWORD:?DB_PASSWORD wajib diset}`); the container will refuse to start without them.
- The dev `docker-compose.yml` requires `DB_PASSWORD` to be set (`${DB_PASSWORD:?DB_PASSWORD harus diset di .env}`) for the MariaDB service.
- `composer.json`'s `post-root-package-install` and `post-update-cmd` scripts automatically copy `.env.example` to `.env` if `.env` does not exist, ensuring a baseline environment is always present after installation.
- `config/app.php` hardcodes `cipher => 'AES-256-CBC'`; changing encryption algorithms requires modifying this file rather than an env var.