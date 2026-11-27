---
kind: configuration_system
name: Laravel Configuration System via .env and config/*.php
category: configuration_system
scope:
    - '**'
source_files:
    - .env.example
    - config/app.php
    - config/database.php
    - config/logging.php
    - config/mail.php
    - config/services.php
    - config/session.php
    - config/cache.php
    - config/queue.php
    - config/filesystems.php
    - bootstrap/app.php
---

## Approach

The application uses the standard Laravel configuration system: PHP arrays in `config/*.php` are layered on top of environment variables loaded from `.env` (with `.env.example` as the template). There is no custom configuration loader, YAML/TOML parser, feature-flag service, or secrets manager — all runtime values flow through Laravel's built-in `env()` helper.

## Key Files

- `.env.example` — master template of every required/optional env var (app, DB, session, cache, queue, mail, AWS, Redis, external API).
- `config/app.php` — app name, env, debug, URL, timezone (`Asia/Jakarta`), locale (`id`), fallback locale (`en`), faker locale, encryption key/cipher, maintenance driver/store.
- `config/database.php` — default connection (`sqlite` fallback, `mysql` in `.env.example`), per-driver blocks (sqlite/mysql/mariadb/pgsql/sqlsrv), migration table, Redis connections (`default`, `cache`) with retry/backoff settings.
- `config/logging.php` — Monolog-based channels (`stack`, `single`, `daily`, `monthly`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`, `emergency`); default channel and level come from `LOG_CHANNEL` / `LOG_LEVEL`.
- `config/mail.php` — default mailer `log`; transports `smtp`, `ses`, `postmark`, `resend`, `sendmail`, `log`, `array`, plus `failover` and `roundrobin` composite mailers.
- `config/services.php` — third-party credentials (`postmark`, `resend`, `ses`, `slack`) and a project-specific `external_barang` block (`base_url`, `timeout`, `excluded_statuses`, `default_warehouse_id`).
- `config/session.php`, `config/cache.php`, `config/queue.php`, `config/filesystems.php` — framework defaults, all driven by `SESSION_*`, `CACHE_*`, `QUEUE_*`, `FILESYSTEM_*` env vars.
- `bootstrap/app.php` — bootstraps the Application, registers web/console routes, trusts reverse-proxy headers (`X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Port`) for Cloudflare Tunnel deployments, and renders JSON for `api/*` requests.

## Architecture and Conventions

1. **Single source of truth per setting**: each `config/*.php` file declares one logical subsystem; values are read via `env('KEY', 'default')`. Defaults in the config files act as documentation of acceptable values.
2. **Environment overrides only**: production-sensitive values (DB creds, keys, URLs) are never committed; `.env.example` documents them with placeholder values.
3. **External integrations grouped under `services.php`**: third-party services (Postmark, Resend, SES, Slack) and the internal `external_barang` API live in one place, making it easy to add new integrations.
4. **Composite log channels**: the `stack` channel composes multiple channels via `explode(',', (string) env('LOG_STACK', 'single'))`, so operators can enable several sinks at once.
5. **Reverse-proxy aware**: `bootstrap/app.php` calls `$middleware->trustProxies(at: '*', ...)` so HTTPS behind Cloudflare Tunnel is handled correctly — this is a deployment convention rather than an env-driven toggle.
6. **No custom config abstraction layer**: there is no `ConfigServiceProvider`, no `Configuration` class, no validation schema for env vars, and no runtime reload mechanism. The application reads configuration once at bootstrap.
7. **Feature flags via env**: toggles such as `APP_DEBUG`, `SESSION_ENCRYPT`, `APP_MAINTENANCE_DRIVER`, and `EXTERNAL_BARANG_*` serve as feature/environment switches, but they are not centrally enumerated or validated.

## Conventions and Constraints

- Every configurable value is exposed as an `env('VAR_NAME', <default>)` call inside its corresponding `config/*.php` file — this is the pattern enforced by the existing codebase structure.
- Sensitive values (database password, `APP_KEY`, AWS keys, mail credentials) must be supplied via `.env` and must not be committed; `.env.example` contains only placeholders.
- Timezone is fixed to `Asia/Jakarta` (WIB, UTC+7) via `APP_TIMEZONE`; locale defaults to Indonesian (`id`) with English fallback.
- Database default connection falls back to SQLite when no `DB_CONNECTION` is set, while `.env.example` targets MySQL — tests can run against SQLite without a running database server.
- Logging defaults to the `stack` channel writing to `storage/logs/laravel.log` at `debug` level; the `LOG_LEVEL` and `LOG_STACK` env vars control severity and sink composition.
- Mail default transport is `log` (writes to storage), not SMTP — production requires overriding `MAIL_MAILER` and providing host/credentials.
- Redis client defaults to `phpredis`; both `default` and `cache` Redis connections are configured with `max_retries`, `backoff_algorithm`, `backoff_base`, and `backoff_cap` env-backed options.
- The `external_barang` service configuration (`base_url`, `timeout`, `excluded_statuses`, `default_warehouse_id`) is consumed by the `ExternalBarangApiService` / `ExternalBarangSyncService` domain services — adding a new env var here requires updating those consumers.