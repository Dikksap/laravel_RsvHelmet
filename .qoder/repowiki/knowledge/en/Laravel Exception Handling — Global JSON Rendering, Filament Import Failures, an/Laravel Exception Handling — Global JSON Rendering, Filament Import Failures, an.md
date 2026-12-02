---
kind: error_handling
name: Laravel Exception Handling — Global JSON Rendering, Filament Import Failures, and Local try/catch
category: error_handling
scope:
    - '**'
source_files:
    - bootstrap/app.php
    - .claude/skills/laravel-best-practices/rules/error-handling.md
    - app/Filament/Imports/ProductStockImporter.php
    - app/Filament/Imports/ProductionBatchItemImporter.php
    - app/Filament/Imports/StockOpnameLineImporter.php
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Resources/InventoryMovements/InventoryMovementResource.php
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
    - database/seeders/MasterItemSeeder.php
---

## Overview

The RSV Core System uses Laravel's built-in exception system with no custom `App\Exceptions` directory. Error handling is a mix of:

1. A single global configuration in `bootstrap/app.php` that switches exception rendering to JSON for API routes.
2. Filament `RowImportFailedException` used throughout CSV importers to mark individual rows as failed.
3. Local `try / catch (ValidationException)` blocks in Filament pages/resources to surface validation errors inline.
4. Broad `catch (Exception $e)` blocks in service classes that swallow failures from external integrations.
5. A documented best-practices guide under `.claude/skills/laravel-best-practices/rules/error-handling.md` describing the intended pattern (custom exception classes with `report()`/`render()`, `ShouldntReport`, throttling, `context()`), but this pattern is not yet implemented in application code.

## Global exception policy

`bootstrap/app.php` registers one callback via `->withExceptions(...)`. The only rule configured is:

```php
$exceptions->shouldRenderJsonWhen(
    fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
);
```

This makes all unhandled exceptions render as JSON when the request path starts with `api/` or when the client explicitly expects JSON. No custom `report()` callbacks, no `dontReportDuplicates()`, no `throttle()`, and no `render()` overrides are registered. There is no `app/Exceptions` directory, so no domain-specific exception types exist.

## Import-layer errors

CSV imports use Filament's `Filament\Actions\Imports\Exceptions\RowImportFailedException` to reject individual rows while allowing the rest of the import to continue. It is thrown from three importers:

- `app/Filament/Imports/ProductStockImporter.php` — rejects missing item/size columns, unknown parent items, missing size attribute/value, missing variant, and missing warehouse stock.
- `app/Filament/Imports/ProductionBatchItemImporter.php` — rejects missing batch IDs, unknown batches, missing item/size columns, unknown parents, and missing sizes.
- `app/Filament/Imports/StockOpnameLineImporter.php` — rejects missing item codes, unknown items, items not on the physical count list, missing stock-opname documents, and non-draft documents.

Each message is written in Indonesian and includes contextual identifiers (e.g., `Barang induk [{$parentItemName}] tidak ditemukan.`). The importers also provide a `getCompletedNotificationBody()` summary showing successful and failed row counts.

## Validation errors

Validation failures are caught locally in Filament resource pages using `Illuminate\Validation\ValidationException`. Catch sites include:

- `app/Filament/Resources/Deliveries/Pages/ViewDelivery.php` — catches around save operations.
- `app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php`.
- `app/Filament/Resources/InventoryMovements/InventoryMovementResource.php` (create/edit pages and bulk edit).
- `app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php`.

The catch blocks rethrow or otherwise propagate the exception; they do not wrap it into a custom type.

## Service-layer error handling

Service classes handle failures by wrapping calls in broad `try / catch (Exception $e)` blocks rather than throwing typed exceptions:

- `app/Services/ExternalBarangApiService.php` — wraps HTTP calls to the external barang API; catches `Exception` and returns a failure response instead of propagating.
- `app/Services/ExternalBarangSyncService.php` — catches `Exception` around sync loops and around individual sync steps, treating them as non-fatal.

There are no custom exception classes in `app/Services`; business-rule violations are expressed through return values or by letting exceptions bubble up.

## Seeder error handling

`database/seeders/MasterItemSeeder.php` throws `InvalidArgumentException` with a descriptive message (`Unknown item type for code [{$code}].`) inside a `default:` branch of a `match` expression, failing the entire seeder run.

## Documented conventions vs. current code

`.claude/skills/laravel-best-practices/rules/error-handling.md` prescribes a richer pattern: define custom exception classes with `report()` and `render()` methods, implement `ShouldntReport` for exceptions that should not be reported, use `throttle()` for high-volume exceptions, enable `dontReportDuplicates()`, add structured context via `context()`, and define explicit JSON-rendering policy per route group. These are presented as project-wide best practices, but the repository currently implements none of them beyond the global `shouldRenderJsonWhen` rule in `bootstrap/app.php`.

## Conventions observed

- Unhandled exceptions follow Laravel defaults except for the API JSON rendering rule in `bootstrap/app.php`.
- Row-level import failures are signaled exclusively through `RowImportFailedException` from `Filament\Actions\Imports\Exceptions`.
- Validation failures are caught as `ValidationException` at the Filament page/resource boundary.
- External integration failures in services are swallowed via generic `catch (Exception $e)` blocks.
- Business-rule violations in seeders use PHP's native `InvalidArgumentException`.
- Error messages in importers are localized to Indonesian.
- No custom exception hierarchy exists under `app/Exceptions` (the directory is absent).
- The `.claude` skill document describes the intended convention for custom exceptions, reporting, throttling, and context, but it is not enforced by any linter, test, or framework hook.