---
kind: configuration_system
name: Laravel .env + config/ Layered Configuration System
category: configuration_system
scope:
    - '**'
source_files:
    - .env.example
    - bootstrap/app.php
    - config/app.php
    - config/database.php
    - config/cache.php
    - config/session.php
    - config/filesystems.php
    - config/logging.php
    - config/services.php
    - docker/production/php.ini
---

## Approach

The application is a Laravel 12 project that uses the framework's standard layered configuration system: PHP arrays in `config/*.php` provide defaults, while `.env` (and environment variables) override them at runtime via `env()`. There is no custom configuration loader, feature-flag service, or secret manager — all runtime values are read directly from `env()` calls inside the config files.

## Key Files

- `bootstrap/app.php` — Application bootstrap; registers routing, middleware (`trustProxies` for Cloudflare Tunnel / reverse proxy), and JSON exception rendering.
- `config/app.php` — App name, env, debug, URL, timezone (`Asia/Jakarta`), locale (`id`), fallback (`en`), faker locale, encryption key, previous keys, maintenance mode driver/store.
- `config/database.php` — Connections for sqlite, mysql, mariadb, pgsql, sqlsrv; Redis `default` and `cache` connections with backoff/retry options.
- `config/cache.php` — Default store `database`; stores include array, database, file, storage, memcached, redis, dynamodb, octane, failover (database→array).
- `config/session.php` — Driver `database`, JSON serialization, cookie path `/`, SameSite `lax`, http_only true.
- `config/filesystems.php` — Disks: `local` (private), `public` (relative `/storage` URL to avoid CORS with Filament FilePond), `s3`.
- `config/logging.php` — Channels: stack→single, daily, monthly, slack, papertrail, stderr, syslog, errorlog, null, emergency.
- `config/services.php` — Third-party credentials: postmark, resend, ses (AWS), slack, plus a custom `external_barang` service block.
- `config/mail.php`, `config/queue.php`, `config/auth.php` — Framework defaults.
- `.env.example` — Template of every supported environment variable (see below).
- `docker/production/php.ini` — Runtime PHP settings (memory_limit 512M, opcache enabled, expose_php Off, date.timezone Asia/Jakarta).

## Environment Variables (from `.env.example`)

Application identity & behavior:
- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`
- `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=en_US`
- `APP_MAINTENANCE_DRIVER=file` (optional `APP_MAINTENANCE_STORE=database`)
- `BCRYPT_ROUNDS=12`

Logging:
- `LOG_CHANNEL=stack`, `LOG_STACK=single`, `LOG_DEPRECATIONS_CHANNEL=null`, `LOG_LEVEL=debug`

Database:
- `DB_CONNECTION=mysql`, `DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE=rsv_helmet`, `DB_USERNAME=laravel`, `DB_PASSWORD=changeme`, `DB_ROOT_PASSWORD=rootpassword`

Session:
- `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_ENCRYPT=false`, `SESSION_PATH=/`, `SESSION_DOMAIN=null`

Broadcasting, filesystem, queue, cache:
- `BROADCAST_CONNECTION=log`, `FILESYSTEM_DISK=local`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`
- Optional `FILESYSTEM_PUBLIC_URL` (commented out — default relative `/storage` used to avoid CORS)

Redis/Memcached:
- `REDIS_CLIENT=phpredis`, `REDIS_HOST=127.0.0.1`, `REDIS_PASSWORD=null`, `REDIS_PORT=6379`
- `MEMCACHED_HOST=127.0.0.1`

Mail:
- `MAIL_MAILER=log`, `MAIL_SCHEME=null`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=2525`, `MAIL_USERNAME=null`, `MAIL_PASSWORD=null`, `MAIL_FROM_ADDRESS="hello@example.com"`, `MAIL_FROM_NAME="${APP_NAME}"`

AWS/S3:
- `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION=us-east-1`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT=false`

Frontend build:
- `VITE_APP_NAME="${APP_NAME}"`

External integration:
- `EXTERNAL_BARANG_API_URL=http://host.docker.internal:8000` (consumed by `config/services.php` under `external_barang.base_url`)

## Architecture & Conventions

1. **Single source of truth per setting**: Every configurable value lives in exactly one `config/*.php` file and is pulled via `env('VAR', default)` — there is no secondary registry or config facade layer.
2. **Defaults always provided**: Every `env()` call supplies a sensible default, so the app boots without an `.env` file (e.g. `app.php` defaults `APP_ENV` to `production`, `database.php` defaults `DB_CONNECTION` to `sqlite`).
3. **Environment-specific overrides only**: Production differences are expected to be supplied as environment variables (Docker secrets, platform config), not via separate config files.
4. **Service configuration grouped in `services.php`**: Third-party integrations (Postmark, Resend, SES, Slack) and the custom `external_barang` API client live here, keeping credentials isolated from framework config.
5. **Reverse-proxy aware**: `bootstrap/app.php` calls `$middleware->trustProxies(at: '*', headers: ...)` because production runs behind Cloudflare Tunnel which terminates TLS; without this Livewire/Filament login submits over HTTP and gets blocked by the browser.
6. **PHP runtime tuned separately**: `docker/production/php.ini` sets memory, execution time, upload limits, timezone, and enables opcache — these are not controlled via `.env`.
7. **No feature flags**: The codebase does not implement a feature-flag system; toggles would be added as new `env()` entries in `config/app.php` or a dedicated config file following the same pattern.
8. **Secrets are plain env vars**: No vault integration, no encrypted `.env` files, no per-environment config directories — secrets like `APP_KEY`, DB passwords, AWS keys, and API tokens are expected to be injected as environment variables at deploy time.