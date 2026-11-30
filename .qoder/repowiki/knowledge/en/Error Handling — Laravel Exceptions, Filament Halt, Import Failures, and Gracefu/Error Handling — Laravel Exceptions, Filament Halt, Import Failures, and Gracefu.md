---
kind: error_handling
name: Error Handling — Laravel Exceptions, Filament Halt, Import Failures, and Graceful External API Degradation
category: error_handling
scope:
    - '**'
source_files:
    - app/Services/DeliveryService.php
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
    - app/Services/ItemRequestService.php
    - app/Services/StockMovementService.php
    - app/Services/StockOpnameService.php
    - app/Filament/Imports/ProductStockImporter.php
    - app/Filament/Imports/ProductionBatchItemImporter.php
    - app/Filament/Imports/StockOpnameLineImporter.php
    - app/Filament/Pages/DaftarBarangEksternal.php
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Resources/InventoryMovements/InventoryMovementResource.php
    - app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php
    - config/logging.php
    - app/Providers/AppServiceProvider.php
    - lang/id/validation.php
---

## Overview

The repository is a Laravel + Filament application with no custom `app/Exceptions` directory and no global exception handler overrides in `AppServiceProvider`. Error handling therefore relies on Laravel's built-in exception pipeline plus two domain-specific patterns: validation/business-rule errors via `ValidationException`, Filament UI control flow via `Halt`, per-row import failures via `RowImportFailedException`, and graceful degradation for external API calls.

## Exception Types Used

| Type | Where used | Purpose |
|---|---|---|
| `Illuminate\Validation\ValidationException` | Services (`DeliveryService`, `ItemRequestService`, `StockMovementService`, `StockOpnameService`, `ExternalBarangSyncService`), Filament resources/pages, `Models/ProductionBatch.php` | Business-rule violations (wrong state, insufficient stock, invalid batch) presented as form-field messages via `ValidationException::withMessages([...])` |
| `Filament\Actions\Imports\Exceptions\RowImportFailedException` | `app/Filament/Imports/{ProductStockImporter,ProductionBatchItemImporter,StockOpnameLineImporter}.php` | Per-row import validation / lookup failures; the message is shown next to the offending row in the Filament import UI |
| `Filament\Support\Exceptions\Halt` | Filament pages/resources (`DaftarBarangEksternal`, `ViewDelivery`, `InventoryMovementResource`, `ViewStockOpname`) | Stops Filament action execution mid-flight (e.g. after showing a confirmation notification) |
| `Exception` (bare) | `app/Services/ExternalBarangApiService.php`, `app/Services/ExternalBarangSyncService.php` | Catch-all around HTTP calls to the external barang API; caught and logged, never re-thrown |
| `InvalidArgumentException` | `database/seeders/MasterItemSeeder.php` | Seeder input validation |
| `Illuminate\Database\QueryException` | `tests/Feature/DeliveryTest.php` | Test assertion of DB-level constraint failures |

There is no repository-wide sentinel-error class hierarchy; each caller throws the most specific Laravel exception available.

## Conventions Observed

### Business-rule errors → `ValidationException::withMessages`
Business logic that rejects an operation (not a malformed request) throws `ValidationException` with a field-keyed message array so Filament/Livewire renders it inline on the form. Examples from `DeliveryService::ship`:

- Wrong status: `'status' => 'Hanya pengiriman berstatus draft yang bisa dikirim.'`
- Empty lines: `'lines' => 'Tambahkan minimal satu barang sebelum mengirim.'`
- Non-positive quantity: `'lines' => 'Jumlah barang ... harus lebih besar dari 0.'`
- Insufficient stock: `'lines' => 'Stok tidak mencukupi — ...'`

This pattern is consistent across `DeliveryService`, `ItemRequestService`, `StockMovementService`, `StockOpnameService`, and several Filament resource classes.

### Filament action flow → `throw new Halt`
When a Filament action has already displayed its user-facing feedback (usually a success/notification flash), subsequent steps throw `new Halt` to abort further processing without surfacing an error. This appears in ~9 locations across Filament pages/resources where a multi-step wizard or confirmation flow needs early termination.

### Import rows → `RowImportFailedException`
Each importer validates one row and throws `RowImportFailedException` with a localized Indonesian message when the row is invalid (missing required columns, referenced item/batch not found, size attribute missing, document not in draft). The Filament import runner catches these and marks individual rows as failed while continuing the rest of the file.

### External API calls → catch-and-degrade
`ExternalBarangApiService` wraps every HTTP call in `try { ... } catch (Exception $e) { Log::error(...); return default_value; }`. On network failure or non-2xx response the method returns a safe empty structure (`['data' => [], 'meta' => []]`, `null`, or `false` for `ping()`). Errors are recorded via `Log::warning` / `Log::error` with contextual fields (HTTP status, body, kodeBarang, etc.) rather than propagated upward. `ExternalBarangSyncService` follows the same shape.

### Database transactions
Domain services wrap mutating operations in `DB::transaction()` and use `lockForUpdate()` on the primary record before reading related data, ensuring consistency even when business rules throw `ValidationException` inside the transaction.

### Logging configuration
`config/logging.php` defines channels `stack`, `single`, `daily`, `monthly`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`. The default channel is `env('LOG_CHANNEL', 'stack')`; the stack driver composes channels from `LOG_STACK` (default `single`). Deprecations log to `null` by default. No custom Monolog processors or handlers are registered beyond the defaults.

### No custom exception handler
`AppServiceProvider::boot` only configures Filament table date formats; there is no `render` override, no `$dontReport` list, no `$dontFlash` list, and no custom `Handler` class. All unhandled exceptions follow Laravel's default rendering (500 page in production, detailed stack in local).

## Key Files

- `app/Services/DeliveryService.php` — canonical example of `ValidationException::withMessages` inside `DB::transaction` with `lockForUpdate`.
- `app/Services/ExternalBarangApiService.php` — canonical example of try/catch + `Log::error` + safe default return for external I/O.
- `app/Filament/Imports/ProductStockImporter.php`, `ProductionBatchItemImporter.php`, `StockOpnameLineImporter.php` — `RowImportFailedException` usage.
- `app/Filament/Pages/DaftarBarangEksternal.php`, `app/Filament/Resources/Deliveries/Pages/ViewDelivery.php`, `app/Filament/Resources/InventoryMovements/InventoryMovementResource.php`, `app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php` — `throw new Halt` usage.
- `config/logging.php` — logging channels and levels.
- `app/Providers/AppServiceProvider.php` — absence of custom exception handling.
- `lang/id/validation.php` — localized validation messages consumed by `ValidationException`.

## Constraints & Rules

- There is no documented rule enforcing a particular error type; the conventions above are observed patterns, not enforced by linting or tests.
- The only place where behavior is explicitly configured is `config/logging.php`, which sets the default channel to `stack` and the default level to `debug`.
- Tests assert `ValidationException` and `QueryException` directly (e.g. `tests/Feature/DeliveryTest.php`, `tests/Feature/ExternalBarangSyncServiceTest.php`, `tests/Feature/ItemRequestApprovalTest.php`), indicating that callers should propagate those exceptions rather than swallowing them.
- No `panic`/`recover` equivalent exists (PHP does not have panic/recover); no `set_exception_handler` or `register_shutdown_function` is used anywhere in the app.