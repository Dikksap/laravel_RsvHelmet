---
kind: configuration_system
name: Laravel .env + config/ PHP Array Configuration System
category: configuration_system
scope:
    - '**'
source_files:
    - .env.example
    - bootstrap/app.php
    - config/app.php
    - config/database.php
    - config/mail.php
    - config/queue.php
    - config/filesystems.php
    - config/services.php
    - config/logging.php
    - config/cache.php
    - config/session.php
    - config/auth.php
---

## Overview

The application uses the standard Laravel configuration system: runtime values are supplied through a `.env` file (with `.env.example` as the template) and exposed into PHP via `config/*.php` arrays that call `env('KEY', default)`.

There is no custom configuration loader, no YAML/TOML parser, no feature-flag library, and no secrets manager integration — all configuration flows through Laravel's built-in `Illuminate\Support\Facades\Config` / `env()` helper.

## Key Files

- `.env.example` — master list of every environment variable the app expects; serves as the single source of truth for required keys.
- `bootstrap/app.php` — bootstraps the Application, registers middleware (`trustProxies`), and exception handling. This is where proxy trust headers are configured rather than in `config/app.php`.
- `config/app.php` — application name, env, debug, URL, timezone, locale, encryption key, previous keys, maintenance driver/store.
- `config/database.php` — default connection plus `sqlite`, `mysql`, `mariadb`, `pgsql`, `sqlsrv` connections; Redis client, options, `default` and `cache` connections.
- `config/mail.php` — default mailer, `smtp`, `ses`, `postmark`, `resend`, `sendmail`, `log`, `array`, `failover`, `roundrobin` mailers, global `from` address.
- `config/queue.php` — default queue, `sync`, `database`, `beanstalkd`, `sqs`, `redis`, `deferred`, `background`, `failover` connections; batching and failed-job storage.
- `config/filesystems.php` — default disk plus `local`, `public`, `s3` disks and `links` array.
- `config/services.php` — third-party service credentials: `postmark`, `resend`, `ses`, `slack`, and a project-specific `external_barang` entry.
- `config/logging.php`, `config/cache.php`, `config/session.php`, `config/auth.php` — framework defaults used as-is.

## Architecture & Conventions

### Layering order

1. **`.env`** — per-deployment secrets and overrides (DB creds, API keys, AWS creds, `EXTERNAL_BARANG_API_URL`).
2. **`config/*.php`** — typed defaults via `env('X', <default>)`; these are committed to version control.
3. **Runtime bootstrap** — `bootstrap/app.php` applies cross-cutting behavior (proxy trust, JSON exception rendering).

### Environment variables used

From `.env.example` and the config files, the app consumes:

- App identity: `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER`, `APP_MAINTENANCE_STORE`, `APP_PREVIOUS_KEYS`.
- Database: `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `DB_CHARSET`, `DB_COLLATION`, `DB_FOREIGN_KEYS`, `DB_SSLMODE`, `DB_SOCKET`, `DB_QUEUE_CONNECTION`, `DB_QUEUE_TABLE`, `DB_QUEUE`, `DB_QUEUE_RETRY_AFTER`.
- Cache/Redis: `CACHE_STORE`, `CACHE_PREFIX`, `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `REDIS_DB`, `REDIS_CACHE_DB`, `REDIS_MAX_RETRIES`, `REDIS_BACKOFF_ALGORITHM`, `REDIS_BACKOFF_BASE`, `REDIS_BACKOFF_CAP`, `REDIS_CLUSTER`, `REDIS_PERSISTENT`, `REDIS_URL`, `REDIS_USERNAME`, `REDIS_QUEUE_CONNECTION`, `REDIS_QUEUE`.
- Queue: `QUEUE_CONNECTION`, `BEANSTALKD_*`, `SQS_*`, `QUEUE_FAILED_DRIVER`.
- Mail: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `MAIL_EHLO_DOMAIN`, `MAIL_LOG_CHANNEL`, `POSTMARK_API_KEY`, `RESEND_API_KEY`.
- Storage: `FILESYSTEM_DISK`, `FILESYSTEM_PUBLIC_URL`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`, `AWS_URL`, `AWS_ENDPOINT`.
- Logging: `LOG_CHANNEL`, `LOG_STACK`, `LOG_DEPRECATIONS_CHANNEL`, `LOG_LEVEL`.
- Session: `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_PATH`, `SESSION_DOMAIN`.
- Misc: `BCRYPT_ROUNDS`, `VITE_APP_NAME`, `EXTERNAL_BARANG_API_URL`, `EXTERNAL_BARANG_API_TIMEOUT`, `EXTERNAL_BARANG_DEFAULT_WAREHOUSE_ID`, `MEMCACHED_HOST`.

### Project-specific service configuration

`config/services.php` defines an `external_barang` section with `base_url`, `timeout`, `excluded_statuses`, and `default_warehouse_id` — consumed by `app/Services/ExternalBarangApiService.php` and `ExternalBarangSyncService.php`. This is the only non-framework config section added by the project.

### Proxy & reverse-proxy convention

`bootstrap/app.php` calls `$middleware->trustProxies(at: '*', headers: ...)` so requests arriving behind Cloudflare Tunnel / reverse proxy resolve correct scheme/port. The comment explains this is needed because TLS termination happens at the proxy.

### Filesystem URL convention

`config/filesystems.php` sets the `public` disk URL to `env('FILESYSTEM_PUBLIC_URL', '/storage')` with a comment explaining that a relative URL avoids CORS failures when images are previewed from localhost or 127.0.0.1. Absolute URLs derived from `APP_URL` break FilePond previews.

### No feature flags or dynamic config registry

There is no feature flag table, no runtime toggles, and no code that reads arbitrary keys from the database or a separate config store. All toggle-like behavior is expressed as static arrays in config (e.g., `services.external_barang.excluded_statuses`) or in code.

### Secrets handling

Secrets live exclusively in `.env` (not committed). There is no `.env.production` override, no vault integration, and no `config/secrets.php`. Deployment scripts (`deploy.sh`, `docker-compose.prod.yml`, `Dockerfile.prod`) are responsible for injecting the real `.env` at build/deploy time.

## Conventions Observed

- Every configurable value is declared in `.env.example` with a sensible default, then read via `env('KEY', default)` in `config/*.php`.
- Config arrays are plain PHP return statements — no classes, no validation, no schema enforcement.
- Third-party credentials are grouped under `config/services.php` keys matching the package expectations (`postmark`, `resend`, `ses`, `slack`).
- Project-specific external integrations get their own top-level key in `config/services.php` (e.g., `external_barang`).
- Timezone defaults to `Asia/Jakarta` (WIB) as documented in the `timezone` comment in `config/app.php`.
- Default DB connection is `sqlite` in `config/database.php` but `.env.example` sets `DB_CONNECTION=mysql`.
- Default mailer is `log`; production would switch `MAIL_MAILER` to `smtp` or `ses`.
- Default queue is `database`; `QUEUE_CONNECTION=database` is set in `.env.example`.
- Default filesystem disk is `local`; public assets are served from `storage/app/public` linked to `public/storage`.
- Maintenance mode defaults to `file` driver with `database` store.
- Encryption cipher is fixed to `AES-256-CBC` in `config/app.php`.
- `previous_keys` is parsed from a comma-separated `APP_PREVIOUS_KEYS` env var for key rotation.