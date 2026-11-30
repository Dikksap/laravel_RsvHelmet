---
kind: logging_system
name: Laravel Monolog Logging Configuration and Usage
category: logging_system
scope:
    - '**'
source_files:
    - config/logging.php
    - .env.example
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
---

## What system/approach is used

The application uses Laravel's built-in logging subsystem, which wraps the **Monolog** PHP library. No third-party logging package is installed beyond what Laravel ships; all channels, handlers, and processors are configured through `config/logging.php`.

## Key files and packages

- `config/logging.php` — central channel configuration (stack, single, daily, monthly, slack, papertrail, stderr, syslog, errorlog, null, emergency).
- `.env.example` — defines `LOG_CHANNEL=stack`, `LOG_STACK=single`, `LOG_DEPRECATIONS_CHANNEL=null`, `LOG_LEVEL=debug`.
- `storage/logs/laravel.log` — default log file path for the `single`/`daily`/`monthly` channels.
- `app/Services/ExternalBarangApiService.php` — one of the few places that emit logs via `Log::warning()` / `Log::error()`.
- `app/Services/ExternalBarangSyncService.php` — emits `Log::error()` on sync failures.

## Architecture and conventions

### Channel composition

- The default channel is `stack` (`'default' => env('LOG_CHANNEL', 'stack')`).
- The stack composes a list of child channels read from `LOG_STACK` via `explode(',', (string) env('LOG_STACK', 'single'))`. In the example environment this resolves to `["single"]`, so every log goes to `storage_path('logs/laravel.log')`.
- Deprecation warnings are silenced by default (`LOG_DEPRECATIONS_CHANNEL=null`).

### Available sinks

| Channel | Driver / Handler | Destination | Level | Notes |
|---|---|---|---:|---|
| `single` | `single` | `storage/logs/laravel.log` | `env('LOG_LEVEL', 'debug')` | Default in `.env.example` |
| `daily` | `daily` | same file, rotated by days | `debug` | `max_files = env('LOG_DAILY_DAYS', 14)` |
| `monthly` | `monthly` | same file, capped at 3 files | `debug` | |
| `slack` | `slack` | webhook URL | `critical` | Requires `LOG_SLACK_WEBHOOK_URL` |
| `papertrail` | `monolog` + `SyslogUdpHandler` | TLS UDP to Papertrail host/port | `debug` | Uses `PsrLogMessageProcessor` |
| `stderr` | `monolog` + `StreamHandler` | `php://stderr` | `debug` | Uses `PsrLogMessageProcessor` |
| `syslog` | `syslog` | OS syslog | `debug` | Facility defaults to `LOG_USER` |
| `errorlog` | `errorlog` | PHP error_log | `debug` | |
| `null` | `monolog` + `NullHandler` | nowhere | — | Used for deprecations |
| `emergency` | custom fallback | `storage/logs/laravel.log` | — | Minimal config, no driver key |

### Message formatting

- `replace_placeholders => true` is set on `single`, `daily`, `monthly`, `slack`, `syslog`, and `errorlog`, enabling Laravel's named-placeholders syntax in log messages.
- `papertrail` and `stderr` attach `PsrLogMessageProcessor::class`, which converts PSR-3 context arrays into structured fields for downstream collectors.

### Log levels in application code

Only two services currently use the logger, both under `app/Services/`:

- `ExternalBarangApiService` calls `Log::warning()` when fetching the barang list fails and `Log::error()` for connection errors, detail fetch errors, and variant rekap errors.
- `ExternalBarangSyncService` calls `Log::error()` when recording unit stock fails.

All logged messages include a contextual array as the second argument (e.g. `[...]`), following the PSR-3 convention of passing structured data alongside the message string.

## Conventions and constraints

- **Default sink**: Logs go to `storage/logs/laravel.log` unless `LOG_CHANNEL` or `LOG_STACK` is overridden at runtime.
- **Level control**: `LOG_LEVEL` drives the minimum level across channels; the example sets it to `debug`.
- **Stack composition**: `LOG_STACK` accepts a comma-separated list of channel names; the current example only includes `single`.
- **Deprecation logging**: Disabled by default via `LOG_DEPRECATIONS_CHANNEL=null`; can be re-enabled by setting the env var to another channel name.
- **Structured context**: Application-side log calls pass an associative array as the second parameter to `Log::warning()` / `Log::error()`, intended to be consumed by processors such as `PsrLogMessageProcessor`.
- **No custom logger facade or wrapper**: The codebase uses the Laravel `Log` facade directly; there is no application-level logging abstraction layer.