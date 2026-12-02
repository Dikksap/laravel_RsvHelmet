---
kind: logging_system
name: Laravel Monolog Logging via config/logging.php with structured Log::error/warning in Services
category: logging_system
scope:
    - '**'
source_files:
    - config/logging.php
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
    - app/Console/Commands/SyncExternalBarangCommand.php
---

## What system/approach is used

The application uses Laravel's built-in logging subsystem, which is backed by **Monolog**. There is no custom logger class or PSR-3 wrapper — code calls `Illuminate\Support\Facades\Log` directly. The default channel is a `stack` that composes one or more channels defined in `config/logging.php`, and the active channel/level are driven entirely by environment variables (`LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL`).

## Key files and packages

- `config/logging.php` — the single source of truth for all channels, drivers, levels, and processors.
- `app/Services/ExternalBarangApiService.php` — uses `Log::warning()` / `Log::error()` with contextual arrays.
- `app/Services/ExternalBarangSyncService.php` — uses `Log::error()` with contextual arrays.
- `storage/logs/laravel.log` — the default single-file sink path.
- `docker/production/php.ini` — PHP error reporting configuration (not part of the log channel stack).

## Architecture and conventions

### Channel composition

- `default` → `env('LOG_CHANNEL', 'stack')`.
- `stack` driver reads `env('LOG_STACK', 'single')` and splits it on commas, so multiple sinks can be stacked without editing the file.
- `deprecations` channel defaults to `'null'` with `trace => false`, meaning deprecation notices are discarded unless explicitly configured.

### Available channels

| Channel | Driver | Notes |
|---|---|---|
| `single` | `single` | Writes to `storage/logs/laravel.log`; level from `LOG_LEVEL`; `replace_placeholders => true`. |
| `daily` | `daily` | Same path as `single`; rotates after `LOG_DAILY_DAYS` (default 14). |
| `monthly` | `monthly` | Same path; caps at 3 files. |
| `slack` | `slack` | Requires `LOG_SLACK_WEBHOOK_URL`; level defaults to `critical`. |
| `papertrail` | `monolog` + `SyslogUdpHandler` | Uses `PsrLogMessageProcessor`. |
| `stderr` | `monolog` + `StreamHandler` | Streams to `php://stderr`; uses `PsrLogMessageProcessor` and optional `LOG_STDERR_FORMATTER`. |
| `syslog` | `syslog` | Facility from `LOG_SYSLOG_FACILITY`. |
| `errorlog` | `errorlog` | Level from `LOG_LEVEL`. |
| `null` | `monolog` + `NullHandler` | Discards everything. |
| `emergency` | `single` | Hard-coded path to `storage/logs/laravel.log`. |

### Structured fields

All application-level log entries use the second argument of `Log::error(...)` / `Log::warning(...)` as an associative array of context fields rather than string interpolation. Observed field names:

- `status`, `body` — HTTP status and response body when the external API returns a non-successful response (`ExternalBarangApiService`).
- `error` — exception message from caught exceptions.
- `kodeBarang` — the external item code being processed.
- `kode_barang` — same concept used elsewhere in the sync service.

No dedicated formatter or processor is registered globally beyond the default `PsrLogMessageProcessor` on `papertrail` and `stderr`. The `single`/`daily`/`monthly` channels rely on Laravel's default Monolog formatter.

### Where logging is used

Logging is concentrated in two service classes that interact with an external API:

- `ExternalBarangApiService::getBarangList()` logs `warning` on non-2xx responses and `error` on connection exceptions.
- `ExternalBarangApiService::getBarangDetail()` and `getRekapVariant()` log `error` on exceptions.
- `ExternalBarangSyncService::sync()` logs `error` when recording a stock unit fails inside a DB transaction.

Console commands (`app/Console/Commands/SyncExternalBarangCommand.php`) use `$this->info()`, `$this->warn()`, `$this->error()` — the standard Artisan command output helpers, not the `Log` facade.

Filament pages/resources use notification builders (e.g. `->warning()`, `->info()`) for user-facing messages; these are UI notifications, not log entries.

### Levels observed

- `warning` — recoverable failures such as a non-successful HTTP response where the method still returns a safe empty payload.
- `error` — unrecoverable failures: network/connection exceptions, and DB transaction failures during sync.
- No `debug`, `info`, `notice`, or `alert` calls were found in the application codebase outside of console commands.

### Level strategy

The effective level is controlled by `LOG_LEVEL` (defaults to `debug`), which applies to every channel that declares `level => env('LOG_LEVEL', 'debug')`. Because `LOG_LEVEL` is read per-channel, changing it changes the threshold for all channels simultaneously. The `slack` channel overrides this with a hard-coded default of `critical`, so Slack only receives critical events unless `LOG_LEVEL` is raised.

## Conventions and constraints

- **Use `Illuminate\Support\Facades\Log`** — both services import it explicitly via `use Illuminate\Support\Facades\Log;` before calling `Log::error(...)` / `Log::warning(...)`.
- **Pass context as an associative array** — every `Log::error` / `Log::warning` call supplies a second argument with named keys (e.g. `error`, `status`, `kodeBarang`) instead of embedding values in the message string.
- **Prefer `warning` for recoverable errors, `error` for unrecoverable ones** — non-2xx HTTP responses are logged as warnings because the methods return empty payloads gracefully; caught exceptions and failed transactions are logged as errors.
- **Default channel is `stack`**, composed from `LOG_STACK` (default `single`); the `emergency` channel writes to the same `storage/logs/laravel.log` path.
- **Deprecation logging is disabled by default** (`deprecations.channel => 'null'`, `trace => false`).
- **`replace_placeholders => true`** is enabled on `single`, `daily`, `monthly`, `slack`, `syslog`, and `errorlog`, allowing `{placeholder}` tokens in messages to be interpolated by Monolog.
- **`stderr` and `papertrail` channels register `PsrLogMessageProcessor`**; other channels do not, so structured context formatting differs between them.