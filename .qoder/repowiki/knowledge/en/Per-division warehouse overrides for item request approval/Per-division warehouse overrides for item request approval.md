---
kind: design
name: Per-division warehouse overrides for item request approval
source: session
category: adr
---

# Per-division warehouse overrides for item request approval

_Source: coding plans from commit period cb34a2d → 337d900 — records intent at planning time; the implementation may lag or differ._

## Context
Item requests from different divisions all moved stock from the same global default warehouse, making it impossible to route approvals per division. The existing `item_request_settings` table held only one global pair of origin/destination warehouses.

## Decision drivers
- support different divisions using different source warehouses
- keep a global fallback for unconfigured divisions
- minimal change to approval flow

## Considered options
- **Add `division_id` column to `item_request_settings` with null=default, override row per division** — pros: single settings table, reuse resolver pattern, cascade delete keeps rows clean; cons: requires migration and resolver changes in service + Filament pages
- **Separate per-division settings table** — pros: cleaner separation of concerns; cons: duplicates schema, two code paths, more maintenance

## Decision
Extend `item_request_settings` with nullable `division_id` (unique FK to `divisions`, cascade delete); `null` means the global default row, non-null is an override. `ItemRequestSetting::forDivision()` returns the complete override or falls back to `current()`. Approval (`ItemRequestService::approve`) and both single/bulk approval UIs resolve the warehouse pair per request's `division_id`.

## Consequences
Settings page now has a second section listing active divisions with their own origin/destination pairs; incomplete overrides are silently ignored in favour of the default. Bulk approval groups lines by origin warehouse + item so mixed-division batches never mix source warehouses. Existing tests remain valid because `ItemRequestSetting::current()` still works for callers that do not pass a division.