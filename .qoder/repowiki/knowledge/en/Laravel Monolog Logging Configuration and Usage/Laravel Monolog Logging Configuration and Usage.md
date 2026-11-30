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

## Overview

The application uses Laravel's built-in logging subsystem, which is a thin wrapper around **Monolog**. There is no custom logger class or dedicated logging package — all log output goes through Laravel's `Log` facade (or the `logger()` helper) and is routed via `config/logging.php`.

## Key Files

- `config/logging.php` — central configuration of channels, drivers, levels, and processors.
- `storage/logs/laravel.log` — default single-file sink for the `single` channel.
- `app/Services/ExternalBarangApiService.php`, `app/Services/ExternalBarangSyncService.php` — primary call sites using `Log::warning(...)` / `Log::error(...)` with contextual arrays.

## Channels and Sinks

`config/logging.php` defines these channels:

| Channel | Driver | Sink / Destination | Level |
|---|---|---|---|
| `stack` | `stack` | Composes one or more child channels from `LOG_STACK` env var (default: `single`) | per child |
| `single` | `single` | `storage_path('logs/laravel.log')` | `env('LOG_LEVEL', 'debug')` |
| `daily` | `daily` | Same file as `single`, rotated by `LOG_DAILY_DAYS` (default 14) | debug |
| `monthly` | `monthly` | Same path, max 3 files | debug |
| `slack` | `slack` | Webhook URL from `LOG_SLACK_WEBHOOK_URL` | critical |
| `papertrail` | `monolog` + `SyslogUdpHandler` | TLS connection to `PAPERTRAIL_URL:PAPERTRAIL_PORT` | debug |
| `stderr` | `monolog` + `StreamHandler` | `php://stderr` | debug |
| `syslog` | `syslog` | OS syslog, facility from `LOG_SYSLOG_FACILITY` (`LOG_USER`) | debug |
| `errorlog` | `errorlog` | PHP error_log | debug |
| `null` | `monolog` + `NullHandler` | discards everything | — |
| `emergency` | (no driver key) | `storage_path('logs/laravel.log')` | — |

The default channel is `env('LOG_CHANNEL', 'stack')`; deprecations are sent to `env('LOG_DEPRECATIONS_CHANNEL', 'null')` (silenced by default).

## Levels and Severity Strategy

- The global minimum level is controlled by `LOG_LEVEL` (defaults to `debug`).
- The `slack` channel overrides its own level to `critical`, so only severe errors reach Slack regardless of `LOG_LEVEL`.
- No application-specific log levels are defined; the standard Monolog levels (`debug`, `info`, `warning`, `error`, `critical`, `alert`, `emergency`) are used.

## Structured Fields

Call sites pass associative arrays as the second argument to `Log::warning` / `Log::error`, e.g. in `ExternalBarangApiService`:

```php
Log::warning('ExternalBarangApiService: Gagal mengambil daftar barang', [
    // context array
]);
```

These arrays become structured fields attached to the log record. The `papertrail`, `stderr`, and `emergency` channels additionally register `Monolog\Processor\PsrLogMessageProcessor`, which interpolates `{placeholder}` tokens in messages before writing.

## Placeholders

Every file-based / stream-based channel sets `'replace_placeholders' => true`, enabling Monolog's `%context%`, `%extra%`, `%level_name%`, `%channel%`, `%datetime%`, `%message%` interpolation.

## Conventions Observed

- Log messages use Indonesian text (e.g. `"Gagal mencatat stok unit"`, `"Error koneksi ke API barang"`), prefixed with the service name for traceability.
- Contextual data is always supplied as an associative array alongside the message string.
- External API failures are logged at `error` level; non-fatal sync issues use `warning`.
- No custom PSR-3 logger implementation exists; all calls go through the `Illuminate\Support\Facades\Log` facade.
- No dedicated `app/Logging/` directory or middleware for log enrichment was found.

## Constraints Enforced by Configuration

- Deprecation logs are silenced by default because `LOG_DEPRECATIONS_CHANNEL` defaults to `null` (`config/logging.php` line 35).
- The `stack` channel's child list is read from `LOG_STACK` via `explode(',', ...)`, so it accepts a comma-separated list of channel names (enforced at runtime by Monolog's `StackHandler`).
- Slack webhook delivery requires `LOG_SLACK_WEBHOOK_URL`; without it the handler has no destination.