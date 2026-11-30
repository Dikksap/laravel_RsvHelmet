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

## System Overview

The application uses Laravel's built-in logging subsystem, which is a thin wrapper around the **Monolog** PHP library. There is no custom logger class or framework — all log output goes through Laravel's `Illuminate\Support\Facades\Log` facade (or via dependency injection of `Psr\Log\LoggerInterface`).

## Configuration

- **Config file:** `config/logging.php`
- **Default channel:** `stack` (a Monolog stack), composed from channels listed in `LOG_STACK` env var.
- **Available channels defined in config:** `single`, `daily`, `monthly`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`, plus an `emergency` fallback path.
- **Deprecations channel:** `null` by default (`LOG_DEPRECATIONS_CHANNEL=null`), with trace disabled.
- **Placeholder replacement:** enabled on most channels (`replace_placeholders => true`) so `{foo}` placeholders in messages are interpolated before writing.
- **PSR processor:** `PsrLogMessageProcessor` is attached to the `papertrail` and `stderr` channels, enabling structured PSR-3 context arrays to be serialized into the log line.

Environment variables controlling behavior (from `.env.example`):

| Variable | Default | Meaning |
|---|---:|---|
| `LOG_CHANNEL` | `stack` | Default channel |
| `LOG_STACK` | `single` | Comma-separated list of channels to include in the stack |
| `LOG_LEVEL` | `debug` | Minimum level for each channel |
| `LOG_DEPRECATIONS_CHANNEL` | `null` | Where deprecation warnings go |
| `LOG_DAILY_DAYS` | `14` | Rotation retention for `daily` channel |
| `LOG_SLACK_WEBHOOK_URL` / `LOG_SLACK_USERNAME` / `LOG_SLACK_EMOJI` | — | Slack alerting sink |
| `LOG_STDERR_FORMATTER` | — | Custom formatter for stderr channel |
| `LOG_SYSLOG_FACILITY` | `LOG_USER` | Syslog facility |
| `LOG_PAPERTRAIL_HANDLER` | `SyslogUdpHandler::class` | Papertrail UDP handler |
| `PAPERTRAIL_URL` / `PAPERTRAIL_PORT` | — | Papertrail connection target |

## Sinks and Routing

- **Development/default:** `storage/logs/laravel.log` via the `single` driver (file sink).
- **Rotated files:** `daily` driver writes to the same path but rotates after `LOG_DAILY_DAYS` days.
- **Stdout/stderr:** `stderr` channel writes to `php://stderr`, intended for containerized environments where stdout/stderr is collected by the orchestrator.
- **External sinks:** `slack` (webhook), `papertrail` (UDP syslog), `syslog`, `errorlog` are pre-configured but not active unless their env vars are set.
- **Null sink:** `null` channel discards everything; used for deprecations and testing.

There is no per-channel routing based on log level beyond what each channel's own `level` setting controls. The `stack` channel fans out to every channel listed in `LOG_STACK`.

## Usage Patterns in Code

Structured logging is used sparingly and only in two service classes under `app/Services/`:

- `app/Services/ExternalBarangApiService.php` — calls `Log::warning()` and `Log::error()` with contextual arrays describing API failures (e.g., failed fetch, connection error, detail/rekap variant errors).
- `app/Services/ExternalBarangSyncService.php` — calls `Log::error()` when recording unit stock fails.

Console commands use the command-line helpers `$this->info()` / `$this->error()` rather than the Log facade.

Filament UI feedback uses Filament notification builders (`->warning()`, `->info()`) rather than the application logger — these are user-facing notifications, not server logs.

No other source files in the repository call `Log::`, `logger(`, or `->log(`.

## Conventions Observed

- All production-relevant logging goes through `Illuminate\Support\Facades\Log` (the `Log` facade); there is no custom logger abstraction.
- Contextual data is passed as associative arrays to `Log::warning()` / `Log::error()` (PSR-3 style) — e.g. `[ 'reason' => ..., 'detail' => ... ]`.
- Message strings are written in Indonesian (e.g. `"Gagal mengambil daftar barang"`, `"Error koneksi ke API barang"`), matching the rest of the application's language.
- Console I/O uses `$this->info()` / `$this->error()` on Artisan commands, not the Log facade.
- User-visible status messages in the Filament admin panel use Filament notification builders (`->warning()`, `->info()`) instead of the logger.
- Deprecation logging is intentionally silenced in the default environment (`LOG_DEPRECATIONS_CHANNEL=null`).
- Placeholder replacement is enabled globally on file-based channels, allowing `{variable}` interpolation in log messages.