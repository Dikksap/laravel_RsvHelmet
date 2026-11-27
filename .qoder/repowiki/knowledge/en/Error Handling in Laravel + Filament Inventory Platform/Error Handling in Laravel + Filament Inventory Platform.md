---
kind: error_handling
name: Error Handling in Laravel + Filament Inventory Platform
category: error_handling
scope:
    - '**'
source_files:
    - bootstrap/app.php
    - .claude/skills/laravel-best-practices/rules/error-handling.md
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
    - app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php
---

# Error Handling

## Approach Overview

This Laravel + Filament application uses **Laravel's built-in exception system** rather than a custom error hierarchy. There is no `app/Exceptions` directory and no domain-specific exception classes defined in the codebase. The project follows three complementary patterns:

1. **Centralized JSON rendering policy** — configured in `bootstrap/app.php`.
2. **Validation exceptions** (`Illuminate\Validation\ValidationException`) for user-facing validation failures in Filament pages/resources.
3. **Service-layer try/catch with logging** — external API calls are wrapped in `try { ... } catch (Exception $e)` blocks that log via `Log::error()` / `Log::warning()` and return safe fallback values instead of propagating.

## Key Files

- `bootstrap/app.php` — global exception configuration (JSON rendering policy).
- `.claude/skills/laravel-best-practices/rules/error-handling.md` — documented best practices for exception reporting, `ShouldntReport`, throttling, context, and JSON rendering.
- `app/Services/ExternalBarangApiService.php` — primary example of resilient service-layer error handling.
- `app/Services/ExternalBarangSyncService.php` — combines `ValidationException` throws with per-record `catch (Exception)` isolation.
- `app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php` — demonstrates `prefixFormErrorKeys(ValidationException)` helper used to remap field names for Filament forms.
- `app/Filament/Resources/{Deliveries,InventoryBalances,ItemRequests,StockOpnames}/*` — Filament resources/pages that catch `ValidationException` from form actions.

## Architecture and Conventions

### Global Exception Policy

`bootstrap/app.php` registers a single `withExceptions` callback:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
    );
});
```

This makes all unhandled exceptions render as JSON when the request path starts with `api/` or when the client sends an `Accept: application/json` header. No custom `report()` or `render()` callbacks are registered here; Laravel's default handler is used for everything else.

There is no `App\Exceptions\Handler` override and no custom exception classes under `app/Exceptions` (the directory does not exist).

### Validation Errors

Business-rule violations in Filament resources and services throw `Illuminate\Validation\ValidationException::withMessages([...])`. Examples include:

- `ExternalBarangSyncService::syncVariantOutput` — throws when no eligible units exist or when the requested quantity is zero.
- `InventoryBalanceResource` — throws when stock calculations fail during bulk operations.
- `CreateInventoryMovement` — throws after prefixing field keys so Filament can display them against the correct form fields.

The common pattern around these throws is a `catch (ValidationException $exception)` block in the calling Filament page/resource that re-throws or transforms the exception into a user-visible notification. In `CreateInventoryMovement`, a private helper `prefixFormErrorKeys(ValidationException $exception): ValidationException` rebuilds the message array with Filament field prefixes before returning a new `ValidationException::withMessages($errors)`.

### Service-Layer Resilience

`ExternalBarangApiService` wraps every HTTP call in `try { ... } catch (Exception $e)`:n
- Successful responses are returned normally.
- Non-successful HTTP responses are logged with `Log::warning(...)` and return empty/default arrays (`['data' => [], 'meta' => []]`).
- Network/connection exceptions are logged with `Log::error(...)` and also return safe defaults.
- The `ping()` method catches `Exception` (without binding `$e`) and returns `false`.

`ExternalBarangSyncService` applies the same pattern at the record level inside a loop: each unit sync is wrapped in its own `try { DB::transaction(...) } catch (Exception $e)` so one failing unit logs and continues without aborting the entire batch.

### Logging

Errors are reported through Laravel's `Log` facade with structured context arrays:

- `Log::warning('ExternalBarangApiService: Gagal mengambil daftar barang', ['status' => ..., 'body' => ...])`
- `Log::error('ExternalBarangApiService: Error koneksi ke API barang', ['error' => $e->getMessage()])`
- `Log::error('ExternalBarangSyncService: Gagal mencatat stok unit', ['kodeBarang' => ..., 'error' => $e->getMessage()])`

No custom logger, Sentry integration, or error tracking SDK is present in `composer.json` or the codebase.

### What Is Not Used

- No custom exception class hierarchy (no `app/Exceptions` directory).
- No `throw new RuntimeException` / `throw new InvalidArgumentException` / `throw new ModelNotFoundException` usage found in the scanned files.
- No `panic`/`recover` (not applicable to PHP).
- No middleware-based error transformation — only proxy trust configuration exists in `bootstrap/app.php`.
- No `ShouldntReport` implementation anywhere in the codebase.
- No `dontReportDuplicates()` or `throttle()` usage despite being documented in the skill rules.

## Conventions and Constraints

Observed conventions (descriptive):

- External API calls in services are wrapped in `try/catch (Exception $e)` and never propagate — they log and return safe defaults.
- Business-rule validation failures in Filament resources/services are signaled by throwing `ValidationException::withMessages([...])` rather than returning error codes.
- Filament pages/resources consistently wrap action handlers in `catch (ValidationException $exception)` blocks to convert validation failures into user notifications.
- Form field name remapping for Filament is done by catching `ValidationException` and rebuilding its messages via a helper like `prefixFormErrorKeys`.
- All errors go through `Log::warning` / `Log::error`; there is no separate error channel.
- JSON response rendering for API routes is centralized in `bootstrap/app.php` via `shouldRenderJsonWhen`.

Documented rules (from `.claude/skills/laravel-best-practices/rules/error-handling.md`):

- Prefer defining exception-specific `report()` and `render()` methods on custom exception classes, or register centralized callbacks in `bootstrap/app.php`.
- Use `ShouldntReport` to mark exceptions that should not be reported by the handler.
- Throttle high-volume reports using `throttle()` with a `Lottery` or `Limit` result.
- Enable `dontReportDuplicates()` when the same exception instance may pass through multiple `report()` calls.
- Define explicit JSON rendering policy for API routes via `shouldRenderJsonWhen`.
- Attach structured data to exceptions through `context()` so it merges into the log context.

These are best-practice guidelines stored as a Claude skill; they are not enforced by linting or CI in this repository — the current codebase implements only the JSON-rendering rule and none of the custom exception/reporting patterns.