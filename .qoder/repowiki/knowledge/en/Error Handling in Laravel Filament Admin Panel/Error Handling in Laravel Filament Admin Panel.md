---
kind: error_handling
name: Error Handling in Laravel Filament Admin Panel
category: error_handling
scope:
    - '**'
source_files:
    - config/logging.php
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Imports/ProductStockImporter.php
    - app/Filament/Imports/ProductionBatchItemImporter.php
    - app/Filament/Imports/StockOpnameLineImporter.php
    - .claude/skills/laravel-best-practices/rules/error-handling.md
---

## Overview

This Laravel 13 / Filament v5 application has no custom `app/Exceptions` directory and no centralized exception handler. Error handling is distributed across three layers: (1) service-layer resilience via try/catch + logging, (2) Filament action-level validation error presentation, and (3) row-level import failures. There is no repository-wide sentinel error type hierarchy — errors are represented by framework exceptions (`ValidationException`, `RowImportFailedException`) or plain `Exception`.

## Logging infrastructure

Logging uses the default Laravel Monolog stack configured in `config/logging.php`. The default channel is a `stack` wrapping a `single` file driver writing to `storage/logs/laravel.log` at `debug` level. Additional channels (`daily`, `monthly`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`, `emergency`) are available but not all are wired into the stack. No custom log levels or processors are applied beyond the standard `PsrLogMessageProcessor` on `papertrail` and `stderr`.

## Service-layer pattern: swallow-and-log

`ExternalBarangApiService` demonstrates the dominant pattern for external I/O: every HTTP call is wrapped in `try { ... } catch (Exception $e) { Log::error(...); return fallback; }`. Failures do **not** propagate to callers — instead they return empty arrays or `null`:
- `getBarangList()` returns `['data' => [], 'meta' => []]`
- `getBarangDetail()` returns `null`
- `getRekapVariant()` returns `['data' => [], 'statuses' => [], 'total' => 0]`
- `ping()` returns `false`

The `catch` blocks log contextual data (HTTP status, response body, `kodeBarang`, exception message). One branch (`ping()`) catches `Exception` without binding it to a variable. A separate `Log::warning` path handles non-exceptional HTTP error responses (non-`successful()` responses).

`ExternalBarangSyncService` follows the same shape: individual sync operations wrap their work in try/catch, log with `Log::error('ExternalBarangSyncService: Gagal mencatat stok unit', [...])`, and continue processing other rows.

## Filament action-level validation handling

Filament resource actions catch `Illuminate\Validation\ValidationException` explicitly and convert it into a user-facing notification:

```php
try {
    app(DeliveryService::class)->ship($record);
} catch (ValidationException $exception) {
    Notification::make()
        ->danger()
        ->title('Pengiriman gagal dikirim')
        ->body(collect($exception->errors())->flatten()->first())
        ->persistent()
        ->send();
    throw new Halt;
}
```

After showing the error notification, the action throws `Filament\Support\Exceptions\Halt` to abort further execution of that action's flow. This pattern appears consistently in `ViewDelivery.php` (ship/cancel), `InventoryBalanceResource.php`, `InventoryMovementResource.php`, `CreateInventoryMovement.php`, `ItemRequestResource.php`, and `ViewStockOpname.php`.

## Import-row failure handling

All three importers (`ProductStockImporter`, `ProductionBatchItemImporter`, `StockOpnameLineImporter`) use `Filament\Actions\Imports\Exceptions\RowImportFailedException` to mark individual rows as failed while allowing the rest of the import to proceed. Messages are in Indonesian and describe missing parent items, missing size attributes, missing variants, missing stock entries, invalid batch IDs, etc. The importer's `getCompletedNotificationBody()` reports both successful and failed row counts.

## Conventions observed

- External API calls never bubble exceptions upward; they are caught, logged, and converted to safe defaults.
- Validation failures inside Filament actions are surfaced through `Notification::make()->danger()` followed by `throw new Halt`.
- Row-level import validation uses `RowImportFailedException` rather than throwing generic exceptions.
- All user-facing error messages in this codebase are written in Indonesian.
- There is no custom exception class hierarchy under `app/Exceptions` (the directory does not exist).
- No global exception handler overrides are registered in `bootstrap/app.php` or elsewhere in the codebase.
- `catch (\Exception)` is used in one place (`DaftarBarangEksternal.php`) without binding the exception variable, indicating broad suppression.
- The project's own best-practices guide at `.claude/skills/laravel-best-practices/rules/error-handling.md` prescribes using per-exception `report()`/`render()` methods and centralized `withExceptions` callbacks, but these patterns are not implemented in the application code itself — only the documentation exists.