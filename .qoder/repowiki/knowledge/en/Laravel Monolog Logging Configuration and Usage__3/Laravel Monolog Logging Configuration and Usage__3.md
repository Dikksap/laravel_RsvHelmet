---
kind: logging_system
name: Laravel Monolog Logging Configuration and Usage
category: logging_system
scope:
    - '**'
source_files:
    - config/logging.php
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
---

## System Overview

The application uses Laravel's built-in logging subsystem, which is backed by **Monolog**. There is no custom logger wrapper or dedicated logging package — all log output goes through `Illuminate\Support\Facades\Log`.

## Configuration (`config/logging.php`)

- Default channel: `stack`, composed from the comma-separated list in `LOG_STACK` (defaulting to `single`).
- Deprecations channel defaults to `null` (no deprecation logs).
- Defined channels:
  - `stack` — aggregator over other channels via `LOG_STACK`.
  - `single` — writes to `storage_path('logs/laravel.log')` with level from `LOG_LEVEL` (default `debug`) and `replace_placeholders => true`.
  - `daily` — same path as `single`, rotated by `LOG_DAILY_DAYS` (default 14).
  - `monthly` — same path, max 3 files.
  - `slack` — webhook-based alerts at `critical` level; username/emoji/url come from `LOG_SLACK_WEBHOOK_URL`, `LOG_SLACK_USERNAME`, `LOG_SLACK_EMOJI`.
  - `papertrail` — Monolog handler using `SyslogUdpHandler` with TLS connection string built from `PAPERTRAIL_URL` / `PAPERTRAIL_PORT`; includes `PsrLogMessageProcessor`.
  - `stderr` — streams to `php://stderr` via `StreamHandler`; also uses `PsrLogMessageProcessor`.
  - `syslog` — facility from `LOG_SYSLOG_FACILITY` (default `LOG_USER`).
  - `errorlog` — PHP errorlog driver.
  - `null` — `NullHandler` sink for discarding logs.
  - `emergency` — fallback emergency writer to `storage/logs/laravel.log`.

All file-based channels set `replace_placeholders => true`, enabling Laravel's `{message}` placeholder substitution in log messages.

## Runtime Usage

Logging is used only in two service classes under `app/Services/`:

- `ExternalBarangApiService` — logs HTTP failures against the external barang API:
  - `Log::warning(...)` when a response is not successful (includes `status`, `body`).
  - `Log::error(...)` on exception during `getBarangList`, `getBarangDetail`, and `getRekapVariant` (includes `error` message).
- `ExternalBarangSyncService` — logs per-unit sync failures inside the outer loop of `sync()`:
  - `Log::error(...)` with `kodeBarang` and `error` message when recording an inventory movement fails.

Both use the `Illuminate\Support\Facades\Log` facade directly; there is no custom logger class, PSR-3 adapter, or structured-context helper.

## Log Levels Observed

| Level | Where | Context |
|-------|-------|---------|
| `warning` | `ExternalBarangApiService::getBarangList` | Non-2xx HTTP response from external API |
| `error` | `ExternalBarangApiService` methods | Exceptions thrown while calling external API |
| `error` | `ExternalBarangSyncService::sync` | Exception while persisting a synced unit to the database |

No `info`, `debug`, `notice`, `alert`, or `critical` calls appear in the codebase.

## Structured Fields

Log messages carry associative arrays as context payloads. The fields observed so far are:

- `status`, `body` — HTTP status and response body on failed external API calls.
- `error` — exception message text.
- `kodeBarang` — external item code being processed.

There is no centralized schema or serializer for these fields; each call site defines its own payload shape.

## Sinks and Routing

- The default stack resolves to the `single` channel unless `LOG_STACK` overrides it.
- A separate `browser.log` file exists under `storage/logs/`, but no channel in `config/logging.php` targets it — it is likely produced by a browser-side logger or a third-party package rather than the configured Monolog stack.
- No custom processors, formatters, or middleware are registered beyond the stock Laravel setup.

## Conventions and Constraints

- All log entries go through `Illuminate\Support\Facades\Log`; no alternative logger is instantiated.
- Message strings are human-readable Indonesian/English phrases prefixed with the originating class name (e.g. `ExternalBarangApiService: ...`, `ExternalBarangSyncService: ...`), making them searchable by source.
- Error contexts include the minimal failing identifier (`kodeBarang`, `error`) plus any immediately relevant data (`status`, `body`).
- Placeholder replacement is enabled globally via `replace_placeholders => true` on every file-based channel.