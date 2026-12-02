---
kind: design
name: Per-row production output with per-division warehouse resolution
source: session
category: adr
---

# Per-row production output with per-division warehouse resolution

_Source: coding plans from commit period cb34a2d → 337d900 — records intent at planning time; the implementation may lag or differ._

## Context
Production output must consume materials from a material warehouse and record finished goods into an output warehouse, but the produced item's `division_id` determines which warehouse pair applies. A batch can span multiple divisions, so a single shared warehouse for the whole submission would be wrong.

## Decision drivers
- per-division warehouse selection
- one transaction covering many output items
- no schema changes to the stock ledger
- settings as switchable defaults over batch-level warehouses

## Considered options
- **New `production_settings` table mirroring the item-request-settings pattern (default row + per-division override)** — pros: proven UX, per-field fallback allows overriding only output or only material warehouse, no coupling to approval logic; cons: new table and new Filament page
- **Reuse `item_request_settings` / `ItemRequestSetting`** — pros: fewer tables; cons: approval semantics differ, `resolveFor()` there requires both warehouses, save deletes partial rows — coupling would make both workflows harder to evolve
- **Extend `Transaksi Stok` with per-row warehouses** — pros: reuses existing screen; cons: breaks `StockMovementTest` assumptions of a single shared warehouse, contradicts the requirement for a dedicated production page
- **Use `recordMany()` with one shared warehouse and reject mixed divisions** — pros: simpler service call; cons: blocks legitimate multi-division batches

## Decision
Create `production_settings` (separate from `item_request_settings`) with `material_warehouse_id`, `output_warehouse_id`, and optional `production_batch_id` default, plus per-division override rows. Resolution precedence per output row: division setting → default setting → batch warehouse → error. `ProductionOutputService::record()` iterates rows inside one `DB::transaction`, calling `StockMovementService::recordProductionOutput()` per row so each row gets its own warehouse pair. The `Hasil Produksi` Filament page pre-fills rows from the selected batch's planned items and shows a settings-aware shortage preview.

## Consequences
Two new Filament pages (`Pengaturan Produksi`, `Hasil Produksi`) under the `Produksi` navigation group; no changes to `inventory_movements` or `Transaksi Stok`. Audit trail carries `production_batch_id`, reference `PRODUKSI-{batch_code}`, and a note naming the division plus resolved warehouses. Mixed-division batches are supported because resolution is per row, not per submission. `recordMany()` is intentionally not used because it shares one `warehouse_id` across rows.