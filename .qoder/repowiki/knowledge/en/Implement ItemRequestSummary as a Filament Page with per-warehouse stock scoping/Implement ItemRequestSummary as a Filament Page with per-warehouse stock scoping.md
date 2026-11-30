---
kind: design
name: Implement ItemRequestSummary as a Filament Page with per-warehouse stock scoping
source: session
category: adr
---

# Implement ItemRequestSummary as a Filament Page with per-warehouse stock scoping

_Source: coding plans from commit period 2e6c58e → 810f066 — records intent at planning time; the implementation may lag or differ._

## Context
Need a summary page aggregating item request lines by Item, showing pending/approved/rejected quantities and available stock at a selected warehouse. The existing InventoryBalanceSummary pattern was the closest reference.

## Decision drivers
- reuse established Filament Page + InteractsWithTable pattern
- keep stock scope separate from row filtering so items with zero stock still appear
- avoid schema changes and new models

## Considered options
- **Filament Resource (table-based)** _(rejected)_ — pros: built-in CRUD scaffolding; cons: not appropriate for an aggregate-only read view; pagination behavior differs from AGENTS.md guidance
- **Custom Filament Page with withSum aggregation** — pros: matches InventoryBalanceSummary pattern, supports subheading, header actions, stat cards, and custom filters without extra DB columns

## Decision
Create `ItemRequestSummary` extending `Page` and using `InteractsWithTable`, mirroring `InventoryBalanceSummary`. Aggregation uses `withSum` on `itemRequestLines` filtered by `approval_status` plus `inventoryBalances.quantity_on_hand` scoped to selected warehouses via `getSelectedWarehouseIds()`. Warehouse filter is applied only to the stock sum, not via `whereHas`, so items with no stock in the selected warehouse still render.

## Consequences
The page adds one new Filament Page class, one Blade view, and a `hasMany` relation on `Item`. It reuses the existing `InventoryBalanceSummary` layout and test patterns. Unmapped request lines (`item_id = null`) are excluded because they cannot be attributed to an Item. No database schema or approval workflow changes were introduced.