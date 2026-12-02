---
kind: configuration_system
name: Laravel Configuration System — env-driven, per-subsystem config files with Docker/Compose overrides
category: configuration_system
scope:
    - '**'
source_files:
    - .env.example
    - config/app.php
    - config/database.php
    - config/filesystems.php
    - config/session.php
    - config/cache.php
    - config/logging.php
    - config/mail.php
    - config/queue.php
    - config/services.php
    - config/auth.php
    - bootstrap/app.php
    - docker-compose.prod.yml
    - Dockerfile.prod
    - docker/production/php.ini
---

## Approach

The application is a standard Laravel 12 project. Runtime configuration follows Laravel's built-in pattern: PHP arrays in `config/*.php` are populated via `env()` calls against `.env`, with defaults provided inline. There is no custom configuration loader, no YAML/TOML parser, no feature-flag library, and no secrets manager integration — all runtime values come from environment variables.

## Key Files

- **`.env.example`** — master template of every supported environment variable (APP_*, DB_*, SESSION_*, CACHE_*, QUEUE_*, MAIL_*, AWS_*, REDIS_*, EXTERNAL_BARANG_API_*).
- **`config/app.php`** — app name, env, debug, URL, timezone (`Asia/Jakarta`), locale (`id`), fallback locale (`en`), cipher, key, previous keys, maintenance driver/store.
- **`config/database.php`** — default connection (`sqlite`), connections for sqlite/mysql/mariadb/pgsql/sqlsrv, Redis client (`phpredis`) with `default` and `cache` connections, migration repo table.
- **`config/filesystems.php`** — default disk `local` (`storage_path('app/private')`), `public` disk pointing at `storage_path('app/public')` with relative `/storage` URL (comment explains CORS reason), optional `s3` disk.
- **`config/session.php`** — driver `database`, lifetime 120 min, JSON serialization, cookie derived from `APP_NAME`.
- **`config/cache.php`** — default store `database`, stores: array/database/file/storage/memcached/redis/dynamodb/octane/failover; failover stack is `['database', 'array']`.
- **`config/logging.php`** — default channel `stack` composed from `LOG_STACK` (default `single`); channels include single/daily/monthly/slack/papertrail/stderr/syslog/errorlog/null/emergency.
- **`config/mail.php`** — default mailer `log`; transports smtp/ses/postmark/resend/sendmail/log/array/failover/roundrobin; global `from` address/name.
- **`config/queue.php`** — default connection `database`; connections sync/database/beanstalkd/sqs/redis/deferred/background/failover; failed jobs use `database-uuids`.
- **`config/services.php`** — third-party service credentials: postmark, resend, ses, slack, plus a custom `external_barang` section (`base_url`, `timeout`, `excluded_statuses`, `default_warehouse_id`).
- **`config/auth.php`** — guard `web` with session driver + Eloquent provider backed by `App\Models\User`.
- **`bootstrap/app.php`** — registers web/console routes, health endpoint `/up`, trust proxies for Cloudflare Tunnel reverse proxy (X-Forwarded-* headers), JSON response rendering for `api/*`.
- **`docker-compose.prod.yml`** — production environment overrides: forces `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, MariaDB as `db` service, required vars `APP_KEY` and `DB_PASSWORD` enforced via `${VAR:?message}` syntax.
- **`Dockerfile.prod`** — multi-stage build (Composer → Node/Vite → PHP 8.4-FPM + Nginx + Supervisor); copies `docker/production/php.ini` into `/usr/local/etc/php/conf.d/99-production.ini`.
- **`docker/production/php.ini`** — hardens PHP runtime: `memory_limit=512M`, `max_execution_time=300`, `upload_max_filesize=64M`, `post_max_size=64M`, `date.timezone=Asia/Jakarta`, `expose_php=Off`, opcache enabled with `validate_timestamps=0`.

## Architecture & Conventions

1. **Single source of truth = `.env`**. Every value consumed by the app goes through `env(KEY, default)`. The `config/*.php` files never hold deployment-specific values — they only declare the shape and defaults.
2. **Per-subsystem config files mirror Laravel's layout**: `app`, `auth`, `cache`, `database`, `filesystems`, `logging`, `mail`, `queue`, `session`, `services`. No application-specific config file exists under `config/` beyond these framework-provided ones; domain settings live in the database (`production_settings`, `item_request_settings`, `item_request_setting`) rather than in code.
3. **Environment-variable naming convention**: all variables are uppercase, grouped by subsystem (`APP_*`, `DB_*`, `SESSION_*`, `CACHE_*`, `QUEUE_*`, `MAIL_*`, `AWS_*`, `REDIS_*`, `LOG_*`, `AUTH_*`).
4. **Production overrides via Compose**. `docker-compose.prod.yml` re-declares every critical variable with `${VAR:-default}` or `${VAR:?required}` syntax, so the container image itself carries no secrets. Required variables (`APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`) abort startup if missing.
5. **PHP runtime tuning lives outside Laravel config** in `docker/production/php.ini`, loaded last (`99-production.ini`) so it can override any ini-level setting.
6. **Reverse-proxy awareness**. `bootstrap/app.php` explicitly trusts `*` proxies and forwards `X-Forwarded-For|Proto|Port` because production runs behind a Cloudflare Tunnel that terminates TLS.
7. **No feature flags or dynamic toggles**. Application behavior is driven by database rows (e.g. `production_settings`, `item_request_settings`) resolved at runtime by services like `ProductionOutputService::effectiveSetting()`, not by config flags.
8. **Third-party integrations go in `config/services.php`**. External API base URLs, timeouts, and exclusion lists are declared there and read via `config('services.external_barang.*')`.

## Conventions & Constraints

- All runtime values are loaded through `env()` inside `config/*.php`; there is no custom configuration class or loader.
- Secrets (DB password, APP_KEY, AWS keys, Slack tokens, Postmark/Resend keys) are never committed — only `.env.example` is tracked.
- Production deployments require `APP_KEY` and `DB_PASSWORD` to be set; Compose enforces this with `${VAR:?...}` expansion, failing the container start if absent.
- Timezone is consistently `Asia/Jakarta` across both `config/app.php` (`APP_TIMEZONE`) and `docker/production/php.ini` (`date.timezone`).
- The public filesystem URL is intentionally kept relative (`/storage`) — documented in `config/filesystems.php` comments as necessary to avoid CORS failures with FilePond previews on localhost/127.0.0.1 vs. an absolute `APP_URL`.
- Session data uses JSON serialization (`session.php` `'serialization' => 'json'`) to prevent PHP object gadget-chain attacks if `APP_KEY` leaks.
- Cache keys are prefixed with `Str::slug(APP_NAME).'-cache-'` to avoid collisions when multiple apps share a cache backend.