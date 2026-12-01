---
kind: logging_system
name: Laravel Monolog Logging Stack with Single-File Sinks
category: logging_system
scope:
    - '**'
source_files:
    - config/logging.php
    - .env.example
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
---

## Overview

The application uses Laravel's built-in logging subsystem, which is backed by **Monolog**. There is no custom logger wrapper or dedicated logging package — log calls go directly through `Illuminate\Support\Facades\Log` (or the `logger()` helper) from service classes.

## Configuration

All logging configuration lives in `config/logging.php`. Key settings:

- Default channel: `stack` (`env('LOG_CHANNEL', 'stack')`).
- The stack composes one or more child channels via `LOG_STACK` (default `single`).
- Available channels include `single`, `daily`, `monthly`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, and `null`.
- All file-based channels write to `storage_path('logs/laravel.log')`.
- Placeholder replacement is enabled (`replace_placeholders => true`) on every channel.
- Deprecation logging is disabled by default (`LOG_DEPRECATIONS_CHANNEL=null`).
- A `papertrail` channel is preconfigured using `Monolog\Handler\SyslogUdpHandler` with a TLS connection string built from `PAPERTRAIL_URL` / `PAPERTRAIL_PORT`.
- An `emergency` channel writes to `storage/logs/laravel.log` as a fallback.

Runtime values are driven by environment variables defined in `.env.example`:

| Variable | Default | Meaning |
|---|---:|---|
| `LOG_CHANNEL` | `stack` | Top-level channel |
| `LOG_STACK` | `single` | Composed child channels |
| `LOG_LEVEL` | `debug` | Minimum level per channel |
| `LOG_DEPRECATIONS_CHANNEL` | `null` | Deprecation sink |
| `LOG_SLACK_WEBHOOK_URL` | — | Slack webhook URL |
| `LOG_PAPERTRAIL_HANDLER` | `SyslogUdpHandler::class` | Papertrail handler class |
| `PAPERTRAIL_URL` / `PAPERTRAIL_PORT` | — | Papertrail endpoint |
| `LOG_STDERR_FORMATTER` | — | Stderr formatter class |
| `LOG_SYSLOG_FACILITY` | `LOG_USER` | Syslog facility |

## Usage Pattern

Logging is used sparsely and only in service-layer code that interacts with external systems. Two files contain all log statements in the application:

- `app/Services/ExternalBarangApiService.php` — logs HTTP failures when calling the external barang API.
- `app/Services/ExternalBarangSyncService.php` — logs failures when recording stock-unit data.

Every call follows the same shape:

```php
use Illuminate\Support\Facades\Log;

Log::warning('ExternalBarangApiService: Gagal mengambil daftar barang', [
    'status' => $response->status(),
    'body'   => $response->body(),
]);
```

Observed levels:
- `Log::warning` for non-fatal API response errors (e.g., unsuccessful HTTP status).
- `Log::error` for exceptions thrown while connecting to or parsing the external API.

No `Log::info`, `Log::debug`, `Log::critical`, or `Log::notice` calls were found in the application codebase.

## Structured Fields

Log entries carry a second argument — an associative array of structured context fields. Common keys observed:

- `status` — HTTP response status code.
- `body` — Raw HTTP response body.
- `error` — Exception message.
- `kodeBarang` — External item code being fetched.

There is no custom PSR-3 processor adding request IDs, user IDs, correlation IDs, or tenant identifiers; context is ad-hoc per call site.

## Conventions Observed

1. Log calls are made exclusively via `Illuminate\Support\Facades\Log`; the `logger()` helper is not used anywhere in the codebase.
2. Only service classes under `app/Services/` emit application logs; controllers, models, Filament resources, and Livewire components do not log directly.
3. Log messages use a `<ClassName>: <human description>` prefix (e.g., `ExternalBarangApiService: Error getBarangDetail`) so that grep/searching by class name isolates the source.
4. Context arrays are always passed as the second argument to attach structured key/value pairs alongside the message.
5. Exceptions caught around external API calls are logged at `error` level and then swallowed — the methods return safe defaults (`[]`, `null`, or empty arrays) rather than rethrowing.
6. No custom Monolog handlers, formatters, or processors are registered in `AppServiceProvider`; the stack relies entirely on the out-of-the-box channels in `config/logging.php`.
7. Deprecation logging is intentionally silenced (`LOG_DEPRECATIONS_CHANNEL=null`) in the default environment.
8. The default production-ready stack composes only the `single` channel, meaning all logs land in one rotating-capable file at `storage/logs/laravel.log`.