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
    - app/Console/Commands/SyncExternalBarangCommand.php
---

## Overview

The application uses Laravel's built-in logging subsystem, which is a thin wrapper around the **Monolog** PHP library. There is no custom logger class or framework — all log output goes through `Illuminate\Support\Facades\Log` (aliased as `Log`) and is configured via `config/logging.php`, with runtime behavior driven by `.env` variables.

## Key Files

- `config/logging.php` — defines channels, drivers, levels, processors, and formatters.
- `.env.example` — default values for `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL`, `LOG_DEPRECATIONS_CHANNEL`.
- `storage/logs/laravel.log` — default file sink (created at runtime).
- `app/Services/ExternalBarangApiService.php` — primary place where structured `Log::warning()` / `Log::error()` calls are used in application code.
- `app/Services/ExternalBarangSyncService.php` — additional `Log::error()` usage.
- `app/Console/Commands/SyncExternalBarangCommand.php` — uses console command helpers `$this->info()` / `$this->error()` (not the Log facade).
- Filament pages (`BomBuilder.php`, `ListExternalItemMappings.php`, `ItemResource.php`) — use Filament notification helpers `->warning()`, `->info()` for UI feedback, not the Log facade.

## Architecture and Conventions

### Channels and Stack

- The default channel is `stack` (`'default' => env('LOG_CHANNEL', 'stack')`).
- The stack composes one or more child channels from `LOG_STACK=single` (comma-separated list).
- Available channels defined in config: `single`, `daily`, `monthly`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`, plus an `emergency` fallback path.
- Deprecation logs are routed to `null` by default (`LOG_DEPRECATIONS_CHANNEL=null`).

### Sinks and Levels

- `single`: writes to `storage_path('logs/laravel.log')` with level from `LOG_LEVEL` (default `debug`), placeholder replacement enabled.
- `daily`: same path, rotates after `LOG_DAILY_DAYS` (default 14) files.
- `monthly`: rotates monthly, keeps 3 files.
- `slack`: webhook-based alerting, defaults to `critical` level.
- `papertrail`: Monolog `SyslogUdpHandler` with TLS connection string built from `PAPERTRAIL_URL` / `PAPERTRAIL_PORT`.
- `stderr`: streams to `php://stderr` using Monolog `StreamHandler`, with optional formatter and `PsrLogMessageProcessor`.
- `syslog` / `errorlog`: native OS sinks.
- `null`: Monolog `NullHandler` (silences logs).

### Structured Fields

Structured context is passed as arrays to `Log::warning()` / `Log::error()` calls. Observed fields include:

- `ExternalBarangApiService`:
  - `Gagal mengambil daftar barang` → context includes API response/error details.
  - `Error koneksi ke API barang` → connection error payload.
  - `Error getBarangDetail` / `Error getRekapVariant` → per-endpoint error payloads.
- `ExternalBarangSyncService`:
  - `Gagal mencatat stok unit` → sync failure context.

No custom Monolog processor or formatter is registered beyond the default `PsrLogMessageProcessor` on `papertrail` and `stderr`. There is no custom JSON formatter; the default Monolog text format is used.

### Log Levels Used

- `warning` — non-fatal external API failures in `ExternalBarangApiService`.
- `error` — connection errors, endpoint failures, and sync write failures.
- Console commands use `$this->info()` / `$this->error()` for CLI output (separate from the Log facade).
- Filament UI uses notification-level helpers (`->warning()`, `->info()`) rather than the Log facade.

### Environment-Driven Behavior

All channel selection, stack composition, and minimum log level come from environment variables:

| Variable | Default | Purpose |
|---|---|---|
| `LOG_CHANNEL` | `stack` | Default channel |
| `LOG_STACK` | `single` | Comma-separated child channels |
| `LOG_LEVEL` | `debug` | Minimum level per channel |
| `LOG_DEPRECATIONS_CHANNEL` | `null` | Where deprecation warnings go |
| `LOG_SLACK_WEBHOOK_URL` | unset | Slack webhook URL |
| `LOG_PAPERTRAIL_HANDLER` | `SyslogUdpHandler` | Papertrail handler class |
| `PAPERTRAIL_URL` / `PAPERTRAIL_PORT` | unset | Papertrail destination |
| `LOG_STDERR_FORMATTER` | unset | Optional stderr formatter class |
| `LOG_SYSLOG_FACILITY` | `LOG_USER` | Syslog facility |

## Conventions and Constraints

- Application code does not define its own logger class or service — it uses the `Log` facade directly from `Illuminate\Support\Facades`.
- Only two services (`ExternalBarangApiService`, `ExternalBarangSyncService`) emit structured logs via the `Log` facade; most other components do not log at all.
- Console command output goes through Symfony-style `$this->info()` / `$this->error()` on the command class, not through the Log facade.
- Filament user-facing messages use Filament notification helpers (`->warning()`, `->info()`) rather than the Log facade.
- No custom log levels are defined; the standard Monolog levels (`debug`, `info`, `notice`, `warning`, `error`, `critical`, `alert`, `emergency`) are used.
- No structured log schema is enforced by code — context arrays are ad-hoc per call site.
- Placeholder replacement is enabled on file-based channels (`replace_placeholders => true`), so `%message%` style tokens are interpolated by Monolog.