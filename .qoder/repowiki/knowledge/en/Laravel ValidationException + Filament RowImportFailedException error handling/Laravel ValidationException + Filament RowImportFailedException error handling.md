---
kind: error_handling
name: Laravel ValidationException + Filament RowImportFailedException error handling
category: error_handling
scope:
    - '**'
source_files:
    - app/Services/ProductionOutputService.php
    - app/Filament/Pages/ProductionOutput.php
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Resources/InventoryMovements/InventoryMovementResource.php
    - app/Filament/Resources/ItemRequests/ItemRequestResource.php
    - app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php
    - app/Livewire/ProductionOutputForm.php
    - app/Filament/Imports/ProductStockImporter.php
    - app/Filament/Imports/ProductionBatchItemImporter.php
    - app/Filament/Imports/StockOpnameLineImporter.php
    - app/Services/ExternalBarangApiService.php
    - app/Console/Commands/SyncExternalBarangCommand.php
    - config/app.php
---

## Approach

The application is a Laravel/Filament app and does not define its own exception hierarchy. Error handling relies on two framework-level mechanisms:

1. **`Illuminate\Validation\ValidationException`** — the primary domain-error signal, thrown from services and caught at the Filament page/resource boundary to re-attach field names to the Livewire form.
2. **`Filament\Actions\Imports\Exceptions\RowImportFailedException`** — used exclusively by CSV importers to mark individual rows as failed while allowing the rest of the batch to continue.

There is no `app/Exceptions` directory in this repository (the only `error-handling.md` file lives under `.claude/skills/laravel-best-practices/rules/`, which is a skill reference, not shipped code). No custom exception classes, no sentinel errors, and no `panic`/`recover` equivalents exist.

## Key files

- `app/Services/ProductionOutputService.php` — central service that throws `ValidationException::withMessages([...])` for every business-rule violation (invalid quantity, missing item, missing active components, unconfigured output/material warehouse or production batch).
- `app/Filament/Pages/ProductionOutput.php` — catches `ValidationException` from `save()`, runs it through `prefixFormErrors()` to namespace messages under the form's state path, then re-throws so Filament renders them inline; otherwise sends a success notification.
- `app/Filament/Resources/Deliveries/Pages/ViewDelivery.php`, `InventoryMovements/*`, `ItemRequests/ItemRequestResource.php`, `StockOpnames/Pages/ViewStockOpname.php`, `Livewire/ProductionOutputForm.php` — same catch-and-prefix pattern around service calls.
- `app/Filament/Imports/ProductStockImporter.php`, `ProductionBatchItemImporter.php`, `StockOpnameLineImporter.php` — throw `RowImportFailedException` per row with Indonesian user-facing messages.
- `app/Services/ExternalBarangApiService.php` — wraps HTTP calls in `try/catch (Exception)` and logs via `Log::warning` / `Log::error`, returning empty arrays or `null` instead of propagating.
- `app/Console/Commands/SyncExternalBarangCommand.php` — uses `$this->error(...)` for CLI failure reporting.
- `config/app.php` — `debug` defaults to `env('APP_DEBUG', false)`, meaning production shows a generic error page rather than stack traces.

## Architecture & conventions

- **Domain validation errors are `ValidationException`s.** Business rules live in services (`ProductionOutputService::record`) and throw `ValidationException::withMessages(['field' => 'message'])`. The message strings are written directly in Indonesian (e.g. `'Jumlah hasil produksi harus lebih dari 0.'`, `'Gudang hasil produksi untuk divisi ... belum diatur di Pengaturan Produksi.'`).
- **Presentation layer owns field prefixing.** Pages/resources wrap each service call in `try { ... } catch (ValidationException $exception) { throw $this->prefixFormErrors($exception); }`. The helper `prefixFormErrors` prepends the form's `statePath()` to every key so Filament/Livewire can bind the message to the correct input.
- **Imports use row-level failures.** Importers throw `RowImportFailedException` with a human-readable reason; Filament's import machinery aggregates these into per-row failure rows rather than aborting the whole batch.
- **External API calls fail silently with logging.** `ExternalBarangApiService` methods return `['data' => [], 'meta' => []]` or `null` after `Log::error(...)`, so callers never see exceptions. A `ping()` method returns `bool` for reachability checks.
- **CLI commands report via `$this->error(...)`** rather than throwing, since they run outside the HTTP request cycle.
- **No global exception handler customization** was found in the bootstrap/providers; the default Laravel `Handler` is used, gated by `APP_DEBUG`.

## Conventions observed

- Domain-layer functions document their throwable type in PHPDoc: e.g. `@throws ValidationException` on `ProductionOutputService::record`.
- Validation messages are keyed by the logical field name (`quantity`, `item_id`, `division_id`) and contain Indonesian text intended for end users.
- Filament pages/resources consistently catch `ValidationException` immediately around service invocations and re-throw through `prefixFormErrors`; there is no shared base controller or middleware doing this centrally.
- Importers consistently throw `RowImportFailedException` (never `ValidationException`) for per-row problems.
- External HTTP interactions are wrapped in `try/catch (Exception)` and logged; they do not bubble up.
- Console commands use `$this->error(...)` for user-visible failures.