---
kind: logging_system
name: Laravel Monolog-Based Logging with Stack Channel and Structured Context
category: logging_system
scope:
    - '**'
source_files:
    - config/logging.php
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
---

## What System/Approach Is Used

The application uses Laravel's built-in logging system backed by **Monolog**. There is no custom logger wrapper or third-party structured-logging library — all log calls go through `Illuminate\Support\Facades\Log`. The configuration in `config/logging.php` defines multiple channels (stack, single, daily, monthly, slack, papertrail, stderr, syslog, errorlog, null) that can be composed via the `stack` channel.

## Key Files and Packages

- `config/logging.php` — central logging configuration defining all channels, their drivers, levels, processors, and handlers.
- `app/Services/ExternalBarangApiService.php` — primary consumer of the Log facade, using `Log::warning` and `Log::error` with contextual arrays.
- `app/Services/ExternalBarangSyncService.php` — secondary consumer, using `Log::error` with context.
- `storage/logs/laravel.log` — default single-file log output path.
- `.env.example` — contains `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL`, `LOG_DAILY_DAYS`, `LOG_SLACK_WEBHOOK_URL`, `LOG_SLACK_USERNAME`, `LOG_SLACK_EMOJI`, `LOG_PAPERTRAIL_HANDLER`, `PAPERTRAIL_URL`, `PAPERTRAIL_PORT`, `LOG_STDERR_FORMATTER`, `LOG_SYSLOG_FACILITY` environment variables for runtime tuning.

## Architecture and Conventions

### Channel Strategy

- `default` channel is set from `env('LOG_CHANNEL', 'stack')` — the stack channel composes one or more child channels based on `LOG_STACK` (comma-separated).
- `deprecations` channel defaults to `null` (no deprecation logs), with `trace` disabled unless `LOG_DEPRECATIONS_TRACE=true`.
- Production-oriented channels include:
  - `daily` — rotates files with `max_files` controlled by `LOG_DAILY_DAYS` (default 14).
  - `slack` — sends critical-level alerts to a Slack webhook (`LOG_SLACK_WEBHOOK_URL`).
  - `papertrail` — UDP handler over TLS to Papertrail via `PAPERTRAIL_URL:PORT`.
  - `stderr` — streams to `php://stderr` with `PsrLogMessageProcessor` for PSR-3 compatible formatting.
  - `syslog` / `errorlog` — OS-level sinks.
  - `null` — drops all logs (useful for testing).

### Log Levels

Levels are configured per-channel via `env('LOG_LEVEL', 'debug')`. In practice, the codebase uses:
- `Log::warning` — for recoverable issues (e.g., external API list retrieval failure).
- `Log::error` — for failures (connection errors, detail/rekap variant fetch errors, stock recording failures).
No usage of `info`, `debug`, `critical`, or `emergency` was found in application code; only `warning` and `error` are used.

### Structured Fields

All logged messages use the two-argument form `Log::level($message, $context)` where `$context` is an associative array. Examples observed:

```php
Log::warning('ExternalBarangApiService: Gagal mengambil daftar barang', [
    // context array
]);
Log::error('ExternalBarangApiService: Error koneksi ke API barang', [
    // context array
]);
```

This produces structured JSON-like entries when combined with a JSON-capable formatter (e.g., the `stderr` channel's `PsrLogMessageProcessor`).

### Message Style

Messages are prefixed with the service class name (e.g., `ExternalBarangApiService:`) to make source attribution easy in aggregated logs. Messages are written in Indonesian mixed with English technical terms (e.g., `Gagal mencatat stok unit`).

### Placeholders

Channels enable `replace_placeholders => true`, allowing named placeholders in message strings to be replaced by context values (a Monolog feature).

## Conventions and Constraints

- **Centralized configuration**: All sink behavior is defined in `config/logging.php`; application code never instantiates Monolog directly.
- **Environment-driven channels**: The active channel(s) are selected at runtime via `LOG_CHANNEL` and `LOG_STACK` — there is no code branch selecting channels.
- **Structured context required**: When additional data is needed, it is passed as the second argument to `Log::level()` rather than interpolated into the message string.
- **Service-scoped prefixes**: Log messages are prefixed with the originating service class name for traceability.
- **Deprecation logging is off by default** (`channel => 'null'`), so deprecation warnings do not pollute logs unless explicitly enabled.
- **No custom logger middleware or PSR-3 adapter**: The project relies entirely on Laravel's `Log` facade and Monolog's built-in processors/handlers.