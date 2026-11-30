---
kind: configuration_system
name: Laravel Configuration System via .env and config/*.php
category: configuration_system
scope:
    - '**'
source_files:
    - .env.example
    - bootstrap/providers.php
    - app/Providers/AppServiceProvider.php
    - config/app.php
    - config/database.php
    - config/services.php
    - config/cache.php
    - config/auth.php
---

## Approach

The application uses the standard Laravel configuration system: runtime settings are loaded from `.env` (dotenv) and merged with PHP arrays in `config/`. There is no custom configuration loader, YAML/TOML parser, or feature-flag library — all configuration goes through `Illuminate\Support\Facades\Config` / `env()`.

## Key Files

- `bootstrap/providers.php` — registers `AppServiceProvider` and `AdminPanelProvider`; this is where the app's own providers are declared (no framework provider overrides).
- `app/Providers/AppServiceProvider.php` — only bootstraps Filament table date-format defaults; no config binding here.
- `config/app.php` — application name, env, debug, URL, timezone (`Asia/Jakarta`), locale (`id`), fallback/faker locales, encryption key, previous keys, maintenance driver/store.
- `config/database.php` — default connection (`sqlite`), connections for sqlite/mysql/mariadb/pgsql/sqlsrv, Redis client/backoff options.
- `config/cache.php`, `config/session.php`, `config/logging.php`, `config/mail.php`, `config/queue.php`, `config/filesystems.php`, `config/auth.php` — framework defaults wired to `env()`.
- `config/services.php` — third-party service credentials (postmark, resend, ses/AWS, slack) plus a domain-specific `external_barang` entry.
- `.env.example` — single source of truth for environment variables used by the app.

## Architecture and Conventions

1. **Environment-first**: Every mutable setting in `config/*.php` is read via `env('VAR_NAME', default)`. Defaults are baked into the PHP array so the app runs out-of-the-box without an `.env` file.
2. **Single `.env.example`**: All environment variables live in `.env.example` under clear groupings — app identity, logging, database, session, broadcast/filesystem/queue/cache, memcached/redis, mail, AWS S3, Vite, and one application-level variable `EXTERNAL_BARANG_API_URL`.
3. **No custom config classes**: The codebase does not define typed configuration objects or a central `Configuration` class. Consumers access values via `config('services.external_barang.base_url')`, `env('DB_HOST')`, etc.
4. **Domain extension via `config/services.php`**: Application-specific external-service configuration is grouped under the `external_barang` key with `base_url`, `timeout`, `excluded_statuses`, and `default_warehouse_id` — mirroring how third-party services are configured.
5. **Vite integration**: `VITE_APP_NAME="${APP_NAME}"` in `.env.example` exposes the app name to the frontend build pipeline.
6. **Dockerized defaults**: `.env.example` targets Docker Compose (`DB_HOST=db`, `MAIL_PORT=2525`, `EXTERNAL_BARANG_API_URL=http://host.docker.internal:8000`).
7. **No secrets management abstraction**: Secrets (DB password, AWS keys, API tokens) are plain `.env` variables; there is no vault integration, encrypted `.env`, or runtime secret injection beyond dotenv.
8. **No feature flags**: Feature toggles are not implemented as a separate system; behavior differences would be driven by `APP_ENV` checks or presence of env vars.

## Conventions and Constraints

- **All runtime configuration goes through `env()` in `config/*.php`** — observed across `app.php`, `database.php`, `cache.php`, `auth.php`, `services.php`, and others. No direct `$_ENV` reads were found in the scanned files.
- **Defaults are provided inline** — every `env()` call supplies a sensible default (e.g. `'production'`, `false`, `'file'`, `'database'`, `'us-east-1'`), so the application boots without a populated `.env`.
- **Application-level env vars follow the `APP_*` prefix** for framework settings (`APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER`, `APP_MAINTENANCE_STORE`) and `DB_*`, `REDIS_*`, `CACHE_*`, `SESSION_*`, `LOG_*`, `MAIL_*`, `AWS_*` prefixes for subsystems.
- **External service configuration is centralized in `config/services.php`** — both third-party (postmark, resend, ses, slack) and the domain-specific `external_barang` block share the same pattern of reading from `env()`.
- **Timezone and locale are fixed to Indonesian defaults** — `APP_TIMEZONE=Asia/Jakarta` and `APP_LOCALE=id` in `.env.example`, with a comment in `config/app.php` explaining the WIB (UTC+7) rationale.
- **Maintenance mode defaults to file driver with database store** — `APP_MAINTENANCE_DRIVER=file`, `APP_MAINTENANCE_STORE=database`.
- **Encryption cipher is hardcoded** — `AES-256-CBC` in `config/app.php`; `APP_KEY` must be set at deploy time (empty in `.env.example`).
- **Previous keys rotation** — `APP_PREVIOUS_KEYS` is parsed as a comma-separated list and filtered to non-empty strings, supporting key rotation without breaking existing encrypted data.