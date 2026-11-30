---
kind: configuration_system
name: Laravel Configuration System — env-driven config files with service-specific overrides
category: configuration_system
scope:
    - '**'
source_files:
    - .env.example
    - bootstrap/app.php
    - app/Providers/AppServiceProvider.php
    - config/app.php
    - config/services.php
    - config/database.php
    - config/session.php
    - config/cache.php
    - config/queue.php
    - config/filesystems.php
    - config/logging.php
    - docker/production/php.ini
---

## Approach

The application uses the standard Laravel configuration system: PHP arrays in `config/*.php` that read values from `.env` via `env()`, plus a single `.env.example` template and production-level PHP runtime settings under `docker/production/php.ini`. There is no custom configuration loader, YAML/TOML config, or feature-flag library — all runtime behavior is driven by environment variables.

## Key Files

- `bootstrap/app.php` — Application bootstrap; registers middleware (`trustProxies`) and exception JSON rendering rules.
- `app/Providers/AppServiceProvider.php` — Boots Filament table defaults (date formats) via `Table::configureUsing`.
- `config/app.php` — Core app identity, timezone, locale, encryption key, maintenance mode driver/store.
- `config/services.php` — Third-party credentials (Postmark, Resend, SES, Slack) and the project-specific `external_barang` service block.
- `config/database.php` — MySQL/MariaDB/PostgreSQL/SQL Server connections + Redis default/cache connections.
- `config/session.php` — Database-backed sessions with JSON serialization.
- `config/cache.php` — Default `database` store with a failover store (`database` → `array`).
- `config/queue.php` — Default `database` queue with `database-uuids` failed-job storage.
- `config/filesystems.php` — `local` private/public disks + S3 disk; public URL forced to relative `/storage` for CORS.
- `config/logging.php` — Monolog stack channel composed from `LOG_STACK`; channels include single/daily/monthly/slack/papertrail/stderr/syslog/errorlog/null/emergency.
- `config/mail.php`, `config/auth.php` — Framework defaults.
- `.env.example` — Single source of truth for every required/optional environment variable.
- `docker/production/php.ini` — Production PHP runtime tuning (memory, execution time, upload limits, Opcache).

## Architecture & Conventions

1. **Layered loading** — `bootstrap/app.php` constructs the `Application` and wires routing/middleware/exceptions before any provider runs. Providers then register framework services and package defaults (e.g. Filament date formats).
2. **Config files as thin shells over `env()`** — Every value in `config/*.php` is sourced from an environment variable with a sensible default. No business logic lives in config files.
3. **Environment variables grouped by concern** in `.env.example`: app identity (`APP_*`), logging (`LOG_*`), database (`DB_*`), session (`SESSION_*`), cache (`CACHE_*`), queue (`QUEUE_*`), mail (`MAIL_*`), AWS (`AWS_*`), Redis (`REDIS_*`), and one application-specific group `EXTERNAL_BARANG_API_*`.
4. **Service-specific config blocks** — External integrations live in `config/services.php` under named keys (e.g. `external_barang.base_url`, `ses.key`, `slack.notifications.bot_user_oauth_token`). The `external_barang` block adds non-default keys like `excluded_statuses` and `default_warehouse_id`.
5. **Production proxy handling** — `bootstrap/app.php` calls `$middleware->trustProxies(at: '*', headers: X_FORWARDED_FOR | X_FORWARDED_PROTO | X_FORWARDED_PORT)` because the app is served behind Cloudflare Tunnel / reverse proxy that terminates TLS; without this Livewire/Filament URLs resolve as `http://` inside HTTPS pages.
6. **PHP runtime vs. application config separation** — PHP-level settings (memory, opcache, timezone) live in `docker/production/php.ini`; application-level settings stay in `.env`/`config/`.
7. **No feature flags or dynamic toggles** — Behavior switches are not implemented via a flag registry; they are controlled by environment variables consumed directly in config files (e.g. `APP_DEBUG`, `SESSION_ENCRYPT`, `FILESYSTEM_DISK`).
8. **Filament customization at boot** — `AppServiceProvider::boot()` sets global Filament table date display formats (`d M Y`, `d M Y H:i`) rather than per-table configuration.

## Conventions & Constraints

- All application configuration is declared as `env('VAR', default)` inside `config/*.php` files; there is no custom config class or validator.
- Secrets (API keys, DB passwords, AWS credentials) are never committed — only `.env.example` is version-controlled.
- Session storage defaults to `database` with JSON serialization (`session.php` hardcodes `'serialization' => 'json'`); cookie name is derived from `APP_NAME` via `Str::slug(APP_NAME . '-session')`.
- Cache prefix is auto-generated as `Str::slug(APP_NAME) . '-cache-'` to avoid collisions between deployments sharing the same Redis/DB.
- Redis key prefix is similarly derived from `APP_NAME` (`Str::slug(APP_NAME) . '-database-'`).
- Filesystem public disk URL is forced to the relative path `/storage` (see comment in `filesystems.php`) so FilePond image previews work across localhost/127.0.0.1/domain without CORS issues.
- Logging defaults to `stack` channel composed from `LOG_STACK` (comma-separated list, default `single`); deprecations go to `null` by default.
- Queue defaults to `database` connection with `after_commit => false` and failed jobs stored via `database-uuids`.
- Maintenance mode driver/store are configurable via `APP_MAINTENANCE_DRIVER` / `APP_MAINTENANCE_STORE` (defaults `file` / `database`).
- Encryption cipher is fixed to `AES-256-CBC`; previous rotation keys are loaded from comma-separated `APP_PREVIOUS_KEYS`.
- Production PHP runtime enforces `memory_limit = 512M`, `max_execution_time = 300`, `upload_max_filesize = 64M`, `post_max_size = 64M`, `date.timezone = Asia/Jakarta`, `expose_php = Off`, and Opcache enabled with `validate_timestamps = 0`.