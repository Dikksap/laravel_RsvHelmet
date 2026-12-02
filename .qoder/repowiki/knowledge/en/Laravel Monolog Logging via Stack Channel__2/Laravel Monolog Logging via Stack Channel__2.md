---
kind: logging_system
name: Laravel Monolog Logging via Stack Channel
category: logging_system
scope:
    - '**'
source_files:
    - config/logging.php
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
---

## System
The application uses Laravel's built-in logging subsystem backed by **Monolog**. There is no custom logger wrapper or PSR-3 adapter — code calls `Illuminate\Support\Facades\Log` directly.

## Configuration
All channel configuration lives in `config/logging.php`. Key settings:
- Default channel: `stack` (read from `LOG_CHANNEL`).
- The `stack` channel composes one or more child channels listed in `LOG_STACK` (default `'single'`).
- Available channels: `single`, `daily`, `monthly`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`, and an `emergency` file channel.
- `replace_placeholders => true` is enabled on most channels, allowing `Log::info('Hello :name', ['name' => $user])` style interpolation.
- Deprecations are routed to the `null` channel (`LOG_DEPRECATIONS_CHANNEL = 'null'`) with tracing disabled.
- `PsrLogMessageProcessor` is attached to `papertrail` and `stderr` channels for structured message formatting.

## Sinks / Channels
- `single`: writes to `storage_path('logs/laravel.log')` at level `debug` (env-driven).
- `daily`: same path, rotated after `LOG_DAILY_DAYS` (default 14) files.
- `monthly`: rotates monthly, keeps 3 files.
- `stderr`: streams to `php://stderr` via Monolog `StreamHandler`.
- `slack`: sends critical-level messages to a Slack webhook (`LOG_SLACK_WEBHOOK_URL`).
- `papertrail`: UDP handler targeting `PAPERTRAIL_URL`/`PAPERTRAIL_PORT`.
- `syslog` / `errorlog`: native OS sinks.
- `null`: drops all events (used for deprecations).

## Usage in application code
Only two service classes log through the facade:

- `app/Services/ExternalBarangApiService.php` — logs API failures:
  - `Log::warning(...)` when the external barang list endpoint returns a non-successful HTTP status, including `status` and `body` fields.
  - `Log::error(...)` for connection errors and per-method failures (`getBarangDetail`, `getRekapVariant`), attaching `error` (and sometimes `kodeBarang`) as context.
- `app/Services/ExternalBarangSyncService.php` — logs sync failures:
  - `Log::error(...)` when recording synced stock units fails, including `kodeBarang` and `error`.

No other files in the repository call `Log::` or `logger()`. The rest of the application (Filament pages, Livewire components, controllers, domain services like `ProductionOutputService`, `StockMovementService`, etc.) does not emit any log entries.

## Conventions observed
- Log messages use Indonesian text prefixed with the originating class name (e.g. `ExternalBarangApiService: Gagal mengambil daftar barang`), making the source identifiable without relying on the logger's channel/context metadata.
- Structured context is passed as the second argument to `Log::warning` / `Log::error` as associative arrays keyed by semantic field names (`status`, `body`, `error`, `kodeBarang`).
- Only warning and error levels are used; there are no `info`, `debug`, `critical`, `alert`, or `emergency` calls in application code.
- No custom formatter, processor, or channel is defined beyond what ships in `config/logging.php`; the stack defaults to the `single` channel unless overridden by environment variables.