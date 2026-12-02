---
kind: logging_system
name: Laravel Monolog Logging via Stack Channel to Single File
category: logging_system
scope:
    - '**'
source_files:
    - config/logging.php
    - .env.example
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
    - app/Console/Commands/SyncExternalBarangCommand.php
    - app/Filament/Pages/BomBuilder.php
---

## What system/approach is used

The application uses Laravel's built-in logging subsystem backed by **Monolog**. There is no custom logger wrapper or PSR-3 facade layer — code calls the `Log` facade directly (e.g. `Log::warning(...)`, `Log::error(...)`). Console commands use the command helpers `$this->info()` / `$this->error()`. Filament UI feedback goes through Filament notification chains (`->warning()`, `->info()`) rather than the logger.

## Key files and packages

- `config/logging.php` — channel definitions, handlers, processors, and default settings.
- `.env.example` — default environment variables for logging: `LOG_CHANNEL=stack`, `LOG_STACK=single`, `LOG_DEPRECATIONS_CHANNEL=null`, `LOG_LEVEL=debug`.
- `storage/logs/laravel.log` — the active log file produced by the `single` channel.
- `app/Services/ExternalBarangApiService.php` — primary place where structured `Log::warning` / `Log::error` calls are made with contextual arrays.
- `app/Services/ExternalBarangSyncService.php` — another service using `Log::error`.
- `app/Console/Commands/SyncExternalBarangCommand.php` — CLI output via `$this->info` / `$this->error`.
- Filament pages under `app/Filament/Pages/BomBuilder.php` and `app/Filament/Resources/Items/ItemResource.php` emit user-facing notifications via `->warning()` / `->info()`.

## Architecture and conventions

### Channels and sinks

`config/logging.php` defines these channels:

| Channel | Driver | Sink / Destination | Level |
|---|---|---|---|
| `stack` | `stack` | Composes other channels from `LOG_STACK` env var | inherits children |
| `single` | `single` | `storage_path('logs/laravel.log')` | `env('LOG_LEVEL', 'debug')` |
| `daily` | `daily` | Same path as single, rotated by `LOG_DAILY_DAYS` (default 14) | debug |
| `monthly` | `monthly` | Same path, max 3 files | debug |
| `slack` | `slack` | Webhook URL from `LOG_SLACK_WEBHOOK_URL` | critical |
| `papertrail` | `monolog` + `SyslogUdpHandler` | UDP to `PAPERTRAIL_URL:PAPERTRAIL_PORT` | debug |
| `stderr` | `monolog` + `StreamHandler` | `php://stderr` | debug |
| `syslog` | `syslog` | OS syslog facility `LOG_USER` | debug |
| `errorlog` | `errorlog` | PHP error_log | debug |
| `null` | `monolog` + `NullHandler` | discard | — |
| `emergency` | custom | `storage_path('logs/laravel.log')` | emergency-level only |

The default `APP_ENV=local` setup routes everything through `stack` → `single`, writing all messages to `storage/logs/laravel.log`. Deprecation logs are explicitly disabled (`LOG_DEPRECATIONS_CHANNEL=null`).

### Processors and formatting

- `PsrLogMessageProcessor` is attached to `papertrail` and `stderr` channels, enabling `{message}` placeholder replacement in those sinks.
- `single`, `daily`, `monthly`, `slack`, `syslog`, and `errorlog` set `replace_placeholders => true`.
- No custom formatter is configured; Monolog's default line format is used.

### Log levels used in application code

Observed usage across the codebase:

- `Log::warning(...)` — non-fatal API failures and sync issues in `ExternalBarangApiService` and `ExternalBarangSyncService`.
- `Log::error(...)` — connection errors and failed stock-unit recording in the same services.
- `$this->info(...)` / `$this->error(...)` — console command progress and failure reporting in `SyncExternalBarangCommand`.
- Filament `->warning()` / `->info()` — user-facing validation warnings on the BomBuilder page and item resource.

No `Log::debug`, `Log::info`, `Log::critical`, or `Log::notice` calls were found in application code; the effective runtime level is `debug` (from `.env.example`), so all observed messages pass through.

### Structured fields

Where `Log::warning` / `Log::error` are used, they pass a second argument array carrying contextual data keyed by descriptive names (e.g. `'ExternalBarangApiService: Gagal mengambil daftar barang'` plus an associative array of request/response details). This follows Monolog's context-array convention and enables field-based filtering in downstream log aggregators.

## Conventions and constraints

- **Default sink is a single rotating file**: `LOG_CHANNEL=stack` combined with `LOG_STACK=single` means every log message is appended to `storage/logs/laravel.log`. The `daily` and `monthly` channels exist but are not part of the default stack.
- **Deprecations are silenced**: `LOG_DEPRECATIONS_CHANNEL=null` in `.env.example` ensures deprecation notices do not pollute the log stream.
- **Placeholder replacement is enabled** on all file/syslog/errorlog/slack channels via `replace_placeholders => true`; `papertrail` and `stderr` achieve the same through `PsrLogMessageProcessor`.
- **Structured logging uses Monolog context arrays**: production code passes a second array argument to `Log::warning` / `Log::error` to attach key-value metadata alongside the message string.
- **CLI output is separate from application logs**: console commands write to the command's own output streams via `$this->info` / `$this->error` rather than the `Log` facade.
- **User-facing warnings go through Filament notifications**, not the logger: Filament pages call `->warning()` / `->info()` on notification builders instead of emitting log entries.
- **No custom logger class or PSR-3 adapter exists**: the `Log` facade is called directly from services, so there is no abstraction boundary around logging.