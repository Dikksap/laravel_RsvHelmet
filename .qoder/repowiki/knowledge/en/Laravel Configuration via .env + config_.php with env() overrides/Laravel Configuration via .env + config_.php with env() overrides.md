---
kind: configuration_system
name: Laravel Configuration via .env + config/*.php with env() overrides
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
    - config/mail.php
    - config/queue.php
    - config/logging.php
    - config/services.php
---

## Approach

The application uses the standard Laravel configuration system: PHP arrays in `config/*.php` provide defaults, and `.env` (or process environment) values override them via `env('KEY', default)` calls. There is no custom configuration loader, YAML/TOML/feature-flag library, or runtime configuration service — all runtime settings flow through Laravel's built-in `Illuminate\Config\Repository`.

## Key Files

- `.env.example` — template of every environment variable consumed by the app (73 keys covering app identity, DB, cache, queue, mail, Redis, AWS, logging, sessions, and a domain-specific `EXTERNAL_BARANG_API_*` group).
- `bootstrap/app.php` — bootstraps the Application; registers proxy trust headers for Cloudflare Tunnel / reverse-proxy deployments so HTTPS scheme is inferred from `X-Forwarded-*` headers.
- `config/app.php` — app name, env, debug, URL, timezone (`Asia/Jakarta`), locale (`id`), fallback/faker locales, encryption key, previous rotation keys, maintenance driver/store.
- `config/database.php` — connections for sqlite/mysql/mariadb/pgsql/sqlsrv plus two Redis clusters (`default`, `cache`) with backoff/retry options.
- `config/cache.php` — default store `database`; stores include array/database/file/storage/memcached/redis/dynamodb/octane/failover; key prefix derived from `APP_NAME`.
- `config/session.php` — default driver `database`; JSON serialization; cookie name derived from `APP_NAME`.
- `config/filesystems.php` — disks `local` (`storage_path('app/private')`), `public` (`storage_path('app/public')`, URL `/storage`), `s3`; public disk intentionally uses a relative URL to avoid CORS issues with FilePond behind a reverse proxy.
- `config/mail.php` — default mailer `log`; transports smtp/ses/postmark/resend/sendmail/log/array/failover/roundrobin; `from` address/name sourced from `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`.
- `config/queue.php` — default connection `database`; connections sync/database/beanstalkd/sqs/redis/deferred/background/failover; failed jobs use `database-uuids` on table `failed_jobs`.
- `config/logging.php` — default channel `stack` composed from comma-separated `LOG_STACK`; channels single/daily/monthly/slack/papertrail/stderr/syslog/errorlog/null/emergency.
- `config/services.php` — third-party credentials (postmark, resend, ses, slack) plus a domain-specific `external_barang` service exposing `base_url`, `timeout`, `excluded_statuses`, `default_warehouse_id`.

## Architecture & Conventions

1. **Two-layer config**: `config/*.php` declares the shape and defaults; `.env` supplies per-environment secrets and deployment-specific values. No code reads `.env` directly — all access goes through `env()`.
2. **Environment variables are the source of truth at deploy time**. Every sensitive value (DB creds, AWS keys, Redis password, API tokens) is an env var; non-sensitive toggles (timezone, locale, log level, session lifetime) are also env-var driven even though they live in `config/app.php` etc.
3. **Domain-specific configuration is grouped under a dedicated service entry** rather than scattered across generic config files: the external barang integration lives entirely in `config/services.php['external_barang']` and is consumed by services like `ExternalBarangApiService` / `ExternalBarangSyncService`.
4. **Deployment-aware defaults**: `bootstrap/app.php` trusts all proxies (`at: '*'`) and forwards `X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Port` — a deliberate choice because production runs behind Cloudflare Tunnel where TLS terminates upstream.
5. **CORS / reverse-proxy awareness** is baked into filesystem config: the public disk URL defaults to `/storage` (relative) instead of `APP_URL/storage`, with a comment explaining that absolute URLs break FilePond image previews due to cross-origin restrictions.
6. **No feature flags, no runtime config mutation**: there is no `FeatureFlag` class, no dynamic toggle registry, and no code that writes back to `.env`. Configuration is immutable after bootstrap.
7. **Secrets are not committed**: `.env` is gitignored (via Laravel defaults); only `.env.example` ships in the repo as a contract for required variables.
8. **PHP-level type coercion is applied inline** where needed: `(bool) env('APP_DEBUG')`, `(int) env('SESSION_LIFETIME')`, `(int) env('EXTERNAL_BARANG_API_TIMEOUT')`, `explode(',', (string) env('LOG_STACK'))`, `array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS', '')))`.

## Conventions & Constraints

- All application settings are accessed through Laravel's `env()` helper inside `config/*.php` files; business code reads them via `config('...')` or injected services — direct `.env` parsing is not used in application code.
- Sensitive values (DB credentials, AWS keys, Redis password, API tokens, Slack token) must be supplied via environment variables and never hard-coded in `config/*.php`.
- The `external_barang` service configuration block in `config/services.php` is the single place to adjust the external inventory API base URL, timeout, excluded statuses, and default warehouse ID.
- Production deployments behind a reverse proxy must preserve `X-Forwarded-*` headers; this is enforced by the `trustProxies('*', ...)` call in `bootstrap/app.php`.
- The public filesystem disk intentionally uses a relative URL (`/storage`) to keep uploads on the same origin as the page when served behind a reverse proxy — changing it to an absolute URL will break FilePond previews due to CORS.
- Cache and Redis key prefixes are derived from `APP_NAME` via `Str::slug()` to avoid collisions between applications sharing infrastructure.
- Session serialization is fixed to `json` (not `php`) in `config/session.php` to mitigate gadget-chain attacks if `APP_KEY` leaks.
- The `APP_PREVIOUS_KEYS` env var supports key rotation by accepting a comma-separated list of prior encryption keys.