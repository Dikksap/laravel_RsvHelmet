---
kind: design
name: Delivery lines are edited in a view-side RelationManager, not inline in the create form
source: session
category: adr
---

# Delivery lines are edited in a view-side RelationManager, not inline in the create form

_Source: coding plans from commit period c841ed2 → 2e6c58e — records intent at planning time; the implementation may lag or differ._

**Status:** accepted

## Context
Adding items to a delivery requires an `InfiniteSelect` Livewire component that filters stockable items by current warehouse balance. Placing it inside a Filament `Repeater` is unsafe because the Livewire field does not render correctly inside repeaters.

## Decision drivers
- Livewire compatibility
- reuse of established ItemRequest/StockOpname pattern
- per-warehouse stock availability filtering

## Considered options
- **Inline Repeater on create form** _(rejected)_ — pros: single-page data entry; cons: `InfiniteSelect` breaks inside `Repeater`; harder to filter by live warehouse balance
- **RelationManager on the view page** — pros: works with Livewire `InfiniteSelect`; reuses ItemRequest/StockOpname UX; can query `InventoryBalance` for available stock at the document's warehouse; cons: two-step workflow (create header, then add lines)

## Decision
Use `LinesRelationManager` attached to the Delivery resource, opened from the view page. Items are selected via `InfiniteSelect` filtered to `is_stockable`, `!has_variants`, positive balance at the document's warehouse, excluding already-added item IDs. Duplicate item rows are rejected.

## Consequences
Users must open the view to add/edit lines, but this avoids Livewire rendering issues and keeps the same UX as other modules.