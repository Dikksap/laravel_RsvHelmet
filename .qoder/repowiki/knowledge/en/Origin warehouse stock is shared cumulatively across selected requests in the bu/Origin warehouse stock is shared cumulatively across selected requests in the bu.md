---
kind: design
name: Origin warehouse stock is shared cumulatively across selected requests in the bulk modal
source: session
category: adr
---

# Origin warehouse stock is shared cumulatively across selected requests in the bulk modal

_Source: coding plans from commit period 810f066 → 6d99d78 — records intent at planning time; the implementation may lag or differ._

## Context
When approving several pending requests at once, the origin warehouse has a finite inventory; defaults must reflect how much stock remains after earlier requests consume it, preventing oversubscription.

## Decision drivers
- inventory correctness
- user-visible defaults
- order-sensitive allocation

## Considered options
- **Independent stock snapshot per selected request** — pros: simpler default computation; cons: later requests could be pre-approved for quantities already consumed by earlier ones
- **Cumulative decrement starting from current InventoryBalance** — pros: first N requests get as much as available; later ones show reduced available/quantity or rejection defaults; cons: allocation order matters — sorted by `created_at` asc then `id` asc

## Decision
Compute `$remaining` from the origin warehouse's `InventoryBalance` once, then iterate selected line rows in `created_at` asc / `id` asc order, decrementing `$remaining[$line->item_id]` whenever a line is approved, and deriving `available_display` and default quantity from the running balance.

## Consequences
The repeater defaults communicate realistic availability across the whole selection set. Rejection defaults ('Barang belum dipetakan.', 'Stok gudang asal tidak tersedia.') surface when `item_id` is null or balance is exhausted.