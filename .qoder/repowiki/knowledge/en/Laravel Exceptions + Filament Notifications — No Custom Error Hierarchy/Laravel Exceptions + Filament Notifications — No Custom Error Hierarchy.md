---
kind: error_handling
name: Laravel Exceptions + Filament Notifications — No Custom Error Hierarchy
category: error_handling
scope:
    - '**'
source_files:
    - bootstrap/app.php
    - app/Filament/Pages/DaftarBarangEksternal.php
    - app/Filament/Resources/Deliveries/Pages/ViewDelivery.php
    - app/Filament/Imports/ProductStockImporter.php
    - app/Filament/Imports/ProductionBatchItemImporter.php
    - app/Filament/Imports/StockOpnameLineImporter.php
---

## Approach

The project uses **Laravel's built-in exception system** with no custom `app/Exceptions` directory (it does not exist). There is no application-wide error-class hierarchy, no sentinel errors, and no `App\Exceptions` namespace. Errors are propagated as standard PHP/Laravel exceptions and surfaced through Filament notifications.

## Global Exception Configuration

All exception rendering is delegated to Laravel defaults via `bootstrap/app.php`:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
    );
});
```

This is the only global customization: JSON responses for requests under `api/*` or when `Accept: application/json` / X-Requested-With indicates JSON. All other exceptions render via Laravel's default HTML error pages (the compiled views in `storage/framework/views`).

There is no custom `Handler::report`, `Handler::render`, or `shouldReport` override — so validation failures, model-not-found, authorization, and unhandled exceptions all follow Laravel's default behavior.

## Validation Errors

Validation errors come from two sources:

1. **Form request / validator** → `Illuminate\Validation\ValidationException`. In Filament Pages this is caught explicitly and turned into a persistent danger notification:
   - `app/Filament/Pages/DaftarBarangEksternal.php` (line 354–362)
   - `app/Filament/Resources/Deliveries/Pages/ViewDelivery.php` (line 128–132)

   Pattern:
   ```php
   } catch (ValidationException $exception) {
       Notification::make()
           ->title('Sinkronisasi gagal')
           ->body(collect($exception->errors())->flatten()->first())
           ->danger()
           ->persistent()
           ->send();
       throw new Halt;
   }
   ```
   The `Halt` exception (Filament action interrupt) stops further action execution after showing the user-facing message.

2. **Import row validation** → `Maatwebsite\Excel\Exceptions\RowImportFailedException` thrown inside importers (`ProductStockImporter`, `ProductionBatchItemImporter`, `StockOpnameLineImporter`) with Indonesian messages such as `"Kolom item dan size wajib diisi."`, `"Barang induk [...] tidak ditemukan."`, etc. These are handled by Maatwebsite Excel's own row-level failure reporting.

## Business-Layer Errors

Business logic lives in `app/Services/` (`DeliveryService`, `ExternalBarangSyncService`, `StockMovementService`, `StockOpnameService`, `BomExplosionService`, `BatchRequirementService`, `BatchProgressService`, `ItemRequestService`). A grep for `throw new` in these services shows they generally let framework/model exceptions propagate rather than wrapping them in custom types. Where domain constraints are violated, callers typically rely on Eloquent/DB exceptions or validate upstream via form rules.

## API vs Web Rendering

- **Web requests**: default Laravel HTML error page.
- **API requests** (`api/*` or JSON-preferring): JSON response via `shouldRenderJsonWhen`.
- **Filament admin actions**: caught locally and converted to `Notification::make()...danger()` UI feedback; then `throw new Halt` to abort the action pipeline.

## Conventions Observed

- No custom exception classes are defined anywhere in the repository.
- No `abort(4xx)` calls were found in application code; HTTP status control is left to Laravel's default handlers.
- User-visible error messages are written in Indonesian within the code (e.g., `"Kolom item dan size wajib diisi."`, `"Dokumen stok opname sudah tidak berstatus draft."`).
- Validation errors are surfaced to users via Filament `Notification` components rather than returned as structured API payloads outside of the `api/*` route prefix.
- Import failures use `RowImportFailedException` per-row with descriptive Indonesian messages.
- Action interruption after showing an error uses Filament's `Halt` exception rather than returning early.

## Constraints Enforced by the Framework

- Any request matching `api/*` or requesting JSON will receive a JSON-rendered exception response (enforced by `bootstrap/app.php`).
- Uncaught exceptions in non-API routes render through Laravel's default exception handler (no overrides present).
- Filament actions that throw `Halt` stop further action processing.