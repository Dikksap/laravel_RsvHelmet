---
kind: error_handling
name: Laravel Exception Handling via bootstrap/app.php with Filament Notifications
category: error_handling
scope:
    - '**'
source_files:
    - bootstrap/app.php
    - .claude/skills/laravel-best-practices/rules/error-handling.md
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php
    - app/Filament/Resources/InventoryMovements/Pages/EditInventoryMovement.php
    - app/Filament/Resources/InventoryMovements/InventoryMovementResource.php
    - app/Filament/Resources/ItemRequests/ItemRequestResource.php
    - app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php
    - app/Filament/Pages/DaftarBarangEksternal.php
    - app/Filament/Imports/ProductStockImporter.php
    - app/Filament/Imports/ProductionBatchItemImporter.php
    - app/Filament/Imports/StockOpnameLineImporter.php
---

## Overview

This Laravel application follows the framework's default exception handling strategy rather than defining custom exception classes or a centralized error domain. There is no `app/Exceptions` directory and no custom exception classes in the codebase — all thrown exceptions are either PHP built-ins, Laravel framework exceptions (e.g. `ValidationException`), or third-party exceptions (e.g. `Maatwebsite\Excel\RowImportFailedException`).

The only application-level configuration for error handling lives in `bootstrap/app.php`, which registers a single global policy: JSON rendering for API routes.

## Centralized Configuration

`bootstrap/app.php` configures the exception pipeline through `Application::configure()->withExceptions(...)`. The sole handler is:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
    );
});
```

This delegates to Laravel's default `Handler` for everything else: unhandled exceptions are logged and rendered as HTML by default; requests matching `api/*` or requesting JSON receive a JSON response.

There is no `report()` callback, no `render()` callback, no `ShouldntReport` usage, no `throttle()`, no `dontReportDuplicates()`, and no custom exception classes — despite the project's own skill document (`/.claude/skills/laravel-best-practices/rules/error-handling.md`) describing these patterns as best practices. The documented pattern exists as guidance but is not implemented in the application code.

## Validation Errors

Validation failures propagate as `Illuminate\Validation\ValidationException`, caught inline in Filament resource pages using explicit `try/catch` blocks that convert them into user-facing notifications:

- `app/Filament/Resources/Deliveries/Pages/ViewDelivery.php` — catches `ValidationException` after save/update operations and surfaces it via Filament notifications.
- `app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php`, `EditInventoryMovement.php` — same pattern around form submission.
- `app/Filament/Resources/InventoryMovements/InventoryMovementResource.php`, `ItemRequests/ItemRequestResource.php`, `InventoryBalances/InventoryBalanceResource.php` — bulk actions wrap mutations in `try/catch (ValidationException)`.
- `app/Filament/Pages/DaftarBarangEksternal.php` — catches both generic `\Exception` and `ValidationException` when syncing external barang data.

The catch blocks do not rethrow; they render a Filament notification and continue normal control flow.

## Import Row Errors

Bulk imports use `Maatwebsite\Excel\RowImportFailedException` to report per-row validation problems. Throw sites include:

- `app/Filament/Imports/ProductStockImporter.php` — missing parent item, missing size attribute, unknown size value.
- `app/Filament/Imports/ProductionBatchItemImporter.php` — missing batch ID, unknown parent item, missing size attribute.
- `app/Filament/Imports/StockOpnameLineImporter.php` — missing item code, unknown item, stock opname not found or not in draft status.

These exceptions carry Indonesian-language messages and are handled by the Excel library's row-failure reporting mechanism rather than application code.

## Success/Error Signaling in Filament

Successful mutations in Filament resources/pages signal completion via the Filament notification builder (e.g. `$notification->success()` or `->success()` on an action result). No equivalent `->error()` calls were observed in the scanned files; failure paths go through `ValidationException` or import row exceptions instead of explicit error notifications.

## Service Layer

The `app/Services/` directory contains business logic (`BatchProgressService`, `BomExplosionService`, `DeliveryService`, `ExternalBarangApiService`, `ItemRequestService`, `StockMovementService`, `StockOpnameService`, etc.) but none of them throw application-specific exceptions. They rely on Laravel/Eloquent exceptions bubbling up to the global handler.

## Conventions Observed

1. **No custom exception hierarchy** — there is no `app/Exceptions` directory and no domain-specific exception classes.
2. **Global JSON policy only** — `bootstrap/app.php` is the single place where exception behavior is configured; it only sets JSON rendering for API routes.
3. **Inline `try/catch` for user-facing validation errors** — Filament pages and resources catch `ValidationException` locally to translate it into Filament notifications rather than letting it bubble.
4. **Import failures use `RowImportFailedException`** — per-row validation errors in Excel imports are reported by throwing this third-party exception with localized messages.
5. **Business services do not define their own error types** — service methods let framework exceptions propagate.
6. **Guidance vs. implementation gap** — the `.claude/skills/laravel-best-practices/rules/error-handling.md` file prescribes custom exception classes with `report()`/`render()`, `ShouldntReport`, `context()`, throttling, and duplicate suppression, but none of these are used in the application code.

## Constraints Enforced by the Framework

- `bootstrap/app.php` is the authoritative location for application-wide exception configuration; any new global policy must be added there.
- Requests matching `api/*` or responding to `Accept: application/json` will always receive JSON-rendered exceptions due to the `shouldRenderJsonWhen` callback.
- `ValidationException` is the canonical representation of form/validation failures and is expected to be caught by Filament UI layers.