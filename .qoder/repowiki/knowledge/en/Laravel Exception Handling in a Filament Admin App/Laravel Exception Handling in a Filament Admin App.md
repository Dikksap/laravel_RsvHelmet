---
kind: error_handling
name: Laravel Exception Handling in a Filament Admin App
category: error_handling
scope:
    - '**'
source_files:
    - bootstrap/app.php
    - .claude/skills/laravel-best-practices/rules/error-handling.md
    - app/Filament/Imports/ProductStockImporter.php
    - app/Filament/Imports/ProductionBatchItemImporter.php
    - app/Filament/Imports/StockOpnameLineImporter.php
    - app/Filament/Pages/DaftarBarangEksternal.php
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Resources/InventoryMovements/InventoryMovementResource.php
    - app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php
    - app/Filament/Resources/ItemRequests/ItemRequestResource.php
    - app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php
    - app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php
    - database/seeders/MasterItemSeeder.php
---

## Approach

The project is a Laravel + Filament application that relies on Laravel's built-in exception system rather than defining custom domain exceptions. There is no `app/Exceptions` directory and no application-specific exception classes. Error handling is therefore thin: the framework's default handler plus one global JSON-rendering policy.

## Central configuration

All exception-related bootstrap logic lives in `bootstrap/app.php`. The only customization is:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
    );
});
```

This tells Laravel to render exceptions as JSON when the request path matches `api/*` or when the client signals JSON expectation. No custom `report()` or `render()` callbacks are registered, so unhandled exceptions fall through to Laravel's default reporter/renderer.

There is no `AppServiceProvider` exception wiring — `app/Providers/AppServiceProvider.php` only configures Filament table date formats.

## Validation errors

Validation failures are handled via Laravel's `ValidationException`, caught inline at the Filament resource/page action level. The pattern is consistent across many resources:

- Wrap the action body in `try { ... } catch (\Illuminate\Validation\ValidationException $exception) { ... }`.
- Re-throw or re-raise the exception so Filament can display it as a form validation error.

Examples found in:
- `app/Filament/Resources/Deliveries/Pages/ViewDelivery.php`
- `app/Filament/Resources/InventoryMovements/InventoryMovementResource.php`
- `app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php`
- `app/Filament/Resources/ItemRequests/ItemRequestResource.php`
- `app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php`
- `app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php`

## Import-row errors

Row-level import validation uses Filament's own exception type `Filament\Actions\Imports\Exceptions\RowImportFailedException`. It is thrown from the `resolveRecord()` method of each importer to mark a single CSV row as failed while allowing the rest of the import to continue. Used by:

- `app/Filament/Imports/ProductStockImporter.php`
- `app/Filament/Imports/ProductionBatchItemImporter.php`
- `app/Filament/Imports/StockOpnameLineImporter.php`

Error messages are written in Indonesian (e.g. "Kolom item dan size wajib diisi.", "Barang induk [...] tidak ditemukan.").

## Flow-control exceptions

Filament's `Filament\Support\Exceptions\Halt` is used as a flow-control signal inside Filament page/action handlers to abort further processing after showing an inline notification. It is thrown in:

- `app/Filament/Pages/DaftarBarangEksternal.php`
- `app/Filament/Resources/Deliveries/Pages/ViewDelivery.php`
- `app/Filament/Resources/InventoryMovements/InventoryMovementResource.php`
- `app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php`

## Other thrown exceptions

- `InvalidArgumentException` is thrown in `database/seeders/MasterItemSeeder.php` for unknown item codes.
- A bare `\Exception` catch block appears in `app/Filament/Pages/DaftarBarangEksternal.php` around an external API call, swallowing the exception silently.
- `app/Services/ExternalBarangApiService.php` contains a `try` block around HTTP calls; its catch behavior should be checked but is not part of a centralized handler.

## Conventions observed

1. **No custom exception hierarchy.** The codebase does not define application-specific exception classes; all business errors are expressed as strings passed to framework exceptions (`RowImportFailedException`, `ValidationException`, `InvalidArgumentException`).
2. **Validation errors are caught locally** in Filament actions rather than propagated upward.
3. **Import failures use per-row exceptions** so the import pipeline can report individual bad rows without aborting the whole job.
4. **User-facing error text is in Indonesian**, matching the app's locale under `lang/id/`.
5. **API responses are JSON-encoded** for `api/*` routes and JSON-preferring requests via the global `shouldRenderJsonWhen` callback.
6. **No global error middleware or central try/catch wrapper** around controllers/services exists; error handling is distributed at the point of failure.
7. **The documented best-practices file** `.claude/skills/laravel-best-practices/rules/error-handling.md` prescribes using `report()`, `render()`, `ShouldntReport`, `context()`, `throttle()`, and `dontReportDuplicates()` on custom exceptions — however, this style guide is not reflected in the actual codebase because no custom exceptions are defined.