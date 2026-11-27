---
kind: design
name: Delivery Order uses a draft → shipped → cancelled state machine with stock posted only on ship
source: session
category: adr
---

# Delivery Order uses a draft → shipped → cancelled state machine with stock posted only on ship

_Source: coding plans from commit period c841ed2 → 2e6c58e — records intent at planning time; the implementation may lag or differ._

**Status:** accepted

## Context
The new Pengiriman (Delivery Order) module needed to reduce warehouse inventory without committing changes until the goods actually leave, while still allowing edits and cancellations.

## Decision drivers
- idempotent posting of stock movements
- ability to edit/cancel before dispatch
- consistency with existing StockOpname pattern

## Considered options
- **Post stock immediately on creation** _(rejected)_ — pros: simpler flow; no separate ship action; cons: draft edits would require reversing movements; risk of premature inventory reduction
- **Draft → shipped → cancelled with stock posted only on ship** — pros: drafts are free to edit/delete; cancellation reverses via existing StockMovementService::delete(); mirrors StockOpname/ItemRequest patterns; cons: requires explicit ship action and status checks

## Decision
Deliveries start as `draft`; lines can be added/edited/deleted freely. The `ship()` action atomically locks the document, validates per-item balances against `InventoryBalance`, writes `out_delivery` movements through `StockMovementService`, then sets `status = shipped` with `shipped_at/shipped_by`. Canceling a shipped delivery deletes its movements (reversing balances); canceling a draft only flips status.

## Consequences
Inventory is accurate only after shipping. Drafts cannot be printed as delivery notes. Cancellation depends on movements still being deletable (i.e., not already consumed by another process).