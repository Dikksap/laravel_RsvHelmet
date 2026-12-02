---
kind: error_handling
name: 'Filament-centric Error Handling: RowImportFailedException, Halt, ValidationException, and Service-Level Logging'
category: error_handling
scope:
    - '**'
source_files:
    - app/Filament/Imports/ProductStockImporter.php
    - app/Filament/Imports/ProductionBatchItemImporter.php
    - app/Filament/Imports/StockOpnameLineImporter.php
    - app/Filament/Pages/DaftarBarangEksternal.php
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Resources/InventoryMovements/InventoryMovementResource.php
    - app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php
    - app/Services/ExternalBarangApiService.php
    - app/Services/ExternalBarangSyncService.php
---

## Overview

This Laravel/Filament application has no custom `app/Exceptions` directory and no global exception handler overrides. Error handling is therefore **delegated to three layers**:

1. **Filament import rows** — domain validation failures inside importers throw `Filament\Actions\Imports\Exceptions\RowImportFailedException`, which Filament's import machinery renders as per-row failure messages.
2. **Filament actions/pages** — user-facing business-rule violations (e.g. "cannot delete a non-draft stock opname") throw `Filament\Support\Exceptions\Halt` after showing a `Notification::make()->danger()` message; this stops the action without bubbling an HTTP error.
3. **Service layer** — external API calls are wrapped in `try/catch (Exception $e)` blocks that log via `Log::error(...)` and return safe defaults (`[]`, `null`, or `['data' => [], 'meta' => []]`) rather than rethrowing.

There is no repository-wide sentinel-error class, no error-code enum, and no `panic/recover` equivalent (PHP). The base `App\Http\Controllers\Controller` is empty, so Laravel's default exception handling applies.

## Key Files

- `app/Filament/Imports/ProductStockImporter.php` — throws `RowImportFailedException` for missing parent item, missing size attribute, unknown size value, etc.
- `app/Filament/Imports/ProductionBatchItemImporter.php` — same pattern: missing batch ID, unknown batch, missing item/size columns.
- `app/Filament/Imports/StockOpnameLineImporter.php` — missing item code, unknown item, item not on the physical count list, document not found / not draft.
- `app/Filament/Pages/DaftarBarangEksternal.php` — catches `ValidationException` from sync services, shows a persistent danger notification, then throws `Halt` to abort the action.
- `app/Filament/Resources/Deliveries/Pages/ViewDelivery.php` — same catch/halt pattern around delivery line operations.
- `app/Filament/Resources/InventoryMovements/InventoryMovementResource.php` — catches `ValidationException` during bulk edit and throws `Halt`.
- `app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php` — catches `ValidationException` when deleting lines and throws `Halt`.
- `app/Services/ExternalBarangApiService.php` — every HTTP call (`getList`, `getBarangDetail`, `getRekapVariant`, `ping`) wraps its block in `catch (Exception $e)` → `Log::error(...)` → safe fallback return.
- `app/Services/ExternalBarangSyncService.php` — logs individual unit-sync failures with `Log::error('ExternalBarangSyncService: Gagal mencatat stok unit', [...])` inside a loop so one bad row does not abort the whole sync; also throws `ValidationException::withMessages([...])` for preconditions like empty batch code or zero units.

## Architecture & Conventions

### Importer errors → `RowImportFailedException`
All three importers use the same vocabulary for row-level validation:
- Missing required column: `'Kolom item dan size wajib diisi.'` / `'Kode barang wajib diisi.'`
- Referential integrity: `"Barang induk [{$parentItemName}] tidak ditemukan."` / `"Kode barang [{$itemCode}] tidak ditemukan."`
- Attribute lookup: `'Atribut ukuran (Ukuran) tidak ditemukan di sistem.'` / `"Ukuran [{$sizeValue}] tidak ditemukan."`
- Document state: `'Dokumen stok opname sudah tidak berstatus draft.'`

These are thrown from within `processRowUsing` callbacks; Filament captures them and marks the row failed while continuing to process other rows.

### Action/business-rule errors → `Halt`
When a Filament page or resource action detects a business rule violation (e.g. trying to delete a finalized stock opname), it first emits a `Notification::make()->danger()->persistent()`, then `throw new Halt`. This prevents the request from completing but avoids a 500 response.

### Service-layer resilience → log-and-fallback
`ExternalBarangApiService` treats the external API as unreliable: network errors, non-2xx responses, and malformed JSON are all swallowed, logged at `warning`/`error` level, and replaced with empty arrays or `null`. The caller must check for these defaults (e.g. `fetchAvailableVariants` falls back from `getRekapVariant` to `getList`).

### Validation errors → `ValidationException::withMessages`
Domain preconditions in `ExternalBarangSyncService` (empty batch code, no eligible units, zero requested quantity) throw `Illuminate\Validation\ValidationException::withMessages([...])`. Call sites (Filament pages/resources) catch `ValidationException`, extract the first message via `collect($exception->errors())->flatten()->first()`, display it as a danger notification, then halt.

### Catch-all `catch (\Exception)` in one place
`DaftarBarangEksternal.php` line 206 uses a bare `catch (\Exception)` around an external API preview call — unlike the typed catches elsewhere — suggesting a defensive fallback for unexpected failures during preview rendering.

## Conventions & Constraints

- **No custom exception classes**: there is no `app/Exceptions` directory; all domain errors are expressed through framework-provided types (`RowImportFailedException`, `Halt`, `ValidationException`).
- **Importers never persist partial data**: each row validation happens before any DB write, and failures are reported per-row via `RowImportFailedException`.
- **User-visible errors go through Filament notifications**, not raw exceptions: every `Halt` is preceded by a `Notification::make()->danger()->send()`.
- **External API failures are non-fatal**: `ExternalBarangApiService` never lets exceptions escape; callers receive empty/default values and decide whether to proceed.
- **Per-unit sync failures are isolated**: `ExternalBarangSyncService::syncFromApi` catches `Exception` around each unit's stock recording and continues iterating, logging only the failing unit.
- **Business-rule preconditions use `ValidationException::withMessages`** with field-keyed messages so they can be rendered uniformly by the catching Filament pages.