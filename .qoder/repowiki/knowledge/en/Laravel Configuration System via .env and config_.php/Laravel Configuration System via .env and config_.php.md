---
kind: configuration_system
name: Laravel Configuration System via .env and config/*.php
category: configuration_system
scope:
    - '**'
source_files:
    - config/app.php
    - config/database.php
    - config/services.php
    - config/logging.php
    - config/session.php
    - config/cache.php
    - config/queue.php
    - config/filesystems.php
    - config/mail.php
    - config/auth.php
    - .env.example
    - app/Providers/AppServiceProvider.php
---

## Approach

The application uses the standard Laravel configuration system: runtime settings are declared as PHP arrays in `config/*.php` files, and every value is resolved through `env('KEY', default)`. There is no custom configuration loader, YAML/TOML parser, or feature-flag library — all environment-driven behavior flows through `.env` (with `.env.example` as the template).

## Key Files

- `config/app.php` — app name, env, debug, URL, timezone (`Asia/Jakarta`), locale (`id`), fallback locale (`en`), faker locale, encryption key/cipher/previous_keys, maintenance driver/store.
- `config/database.php` — default connection (`sqlite`), connections for sqlite/mysql/mariadb/pgsql/sqlsrv, Redis client/options/default/cache pools with backoff/retry settings.
- `config/services.php` — third-party credentials (postmark, resend, ses, slack) plus a project-specific `external_barang` group (`base_url`, `timeout`, `excluded_statuses`, `default_warehouse_id`).
- `config/logging.php` — default channel `stack`, channels: single/daily/monthly/slack/papertrail/stderr/syslog/errorlog/null/emergency; deprecations channel configurable.
- `config/session.php` — driver `database`, lifetime 120 min, JSON serialization, cookie path/domain/same_site/secure/http_only/partitioned.
- `config/cache.php` — default store `database`, stores: array/database/file/storage/memcached/redis/dynamodb/octane/failover; key prefix derived from `APP_NAME`.
- `config/queue.php` — default `database`, connections: sync/database/beanstalkd/sqs/redis/deferred/background/failover; batching table `job_batches`; failed jobs `failed_jobs`.
- `config/filesystems.php` — disks `local` (private), `public` (rooted at `storage/app/public`, URL `/storage`), `s3`; symlink `public/storage -> storage/app/public`.
- `config/mail.php` — default mailer `log`, mailers smtp/ses/postmark/resend/sendmail/log/array/failover/roundrobin; global `from` address/name.
- `config/auth.php` — guard/password broker/model/table/env overrides.
- `.env.example` — master list of all expected `APP_*`, `DB_*`, `SESSION_*`, `LOG_*`, `CACHE_*`, `REDIS_*`, `MAIL_*`, `AWS_*`, `VITE_*`, `EXTERNAL_BARANG_*` variables.
- `app/Providers/AppServiceProvider.php` — registers Filament table date format defaults (not config loading).

## Architecture & Conventions

1. **Single source of truth per subsystem**: each framework subsystem has exactly one `config/<subsystem>.php` file. Application-specific cross-cutting values live in `config/services.php` under a named group (e.g. `services.external_barang.*`).

2. **Environment-first resolution**: every value in every config file is read via `env('VAR_NAME', default)`. Defaults are always provided inline so the app boots without an `.env` file. No code reads `$_ENV` or `getenv` directly.

3. **Type coercion at the config boundary**: numeric and boolean options are cast inside the config file using `(int)`, `(bool)`, or `(string)` casts around `env()` calls (e.g. `cache.php` `'retry_after' => (int) env(...)`; `app.php` `'debug' => (bool) env(...)`). This keeps downstream code free of type guessing.

4. **Application config consumed via `config('group.key')`**: business code never calls `env()` directly. The only non-config-file consumers are:
   - `app/Services/ExternalBarangApiService.php` — reads `config('services.external_barang.base_url')`, `timeout`, `excluded_statuses`.
   - `app/Filament/Pages/DaftarBarangEksternal.php` and `ListExternalItemMappings.php` — read `config('services.external_barang.default_warehouse_id')`.
   - `app/Console/Commands/SyncExternalBarangCommand.php` — falls back to `config('services.external_barang.default_warehouse_id')` when the CLI `--warehouse` option is absent.

5. **Project-specific service group**: external integration settings are isolated in `config/services.php` under the `external_barang` key, making them discoverable by convention rather than scattered across multiple config files.

6. **No custom providers or config bootstrapping**: `AppServiceProvider::register()` is empty; `boot()` only configures Filament table display formats. All configuration is purely declarative.

7. **Secrets and credentials**: secrets (`APP_KEY`, `DB_PASSWORD`, AWS keys, API tokens) are expected to be supplied via `.env` (never committed; only `.env.example` is tracked). The `APP_PREVIOUS_KEYS` variable supports key rotation by accepting a comma-separated list.

8. **Environment variables documented in one place**: `.env.example` enumerates every supported variable with realistic defaults, serving as the contract between deployment and the app.

9. **Naming conventions**:
   - App-level vars use `APP_*`.
   - Database vars use `DB_*` (plus `DB_URL`, `DB_CHARSET`, `DB_COLLATION`, `DB_FOREIGN_KEYS`, `DB_SSLMODE`).
   - Cache/queue/session/redis/mail/logging follow Laravel's standard prefixes.
   - External integration uses `EXTERNAL_BARANG_*`.
   - Vite build-time var is `VITE_APP_NAME`.

## Rules Enforced by the Codebase

- Every configuration value must be exposed through `env('KEY', default)` in its corresponding `config/*.php` file — there is no direct `$_ENV` access anywhere in the application code.
- Business logic must read configuration through `config('group.key')`, not `env()`. The only exceptions are the four locations listed above that read `config('services.external_barang.*')`.
- Numeric and boolean configuration values must be explicitly cast at the config boundary (`(int)`, `(bool)`) so callers receive typed values.
- New environment variables should be added both to the relevant `config/*.php` file AND to `.env.example` so they are discoverable.
- Project-specific third-party credentials belong in `config/services.php` under a descriptive group key rather than being spread across multiple config files.