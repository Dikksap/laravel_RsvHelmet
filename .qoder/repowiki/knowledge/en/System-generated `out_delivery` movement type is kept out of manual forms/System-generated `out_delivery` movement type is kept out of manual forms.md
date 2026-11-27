---
kind: design
name: System-generated `out_delivery` movement type is kept out of manual forms
source: session
category: adr
---

# System-generated `out_delivery` movement type is kept out of manual forms

_Source: coding plans from commit period c841ed2 → 2e6c58e — records intent at planning time; the implementation may lag or differ._

**Status:** accepted

## Context
Delivery stock reductions must go through `StockMovementService::record()` so they carry `delivery_id`, `warehouse_id`, reference code, and note. Allowing users to pick `out_delivery` manually would bypass those invariants.

## Decision drivers
- audit integrity
- preventing accidental double-posting
- separating system-generated vs user-initiated movements

## Considered options
- **Expose `out_delivery` in `formTypeOptions()`** _(rejected)_ — pros: one less special case in service code; cons: users could create orphan movements without `delivery_id` or correct context
- **Keep `out_delivery` only in `typeOptions()` / `outgoingTypes()`** — pros: visible in reports and relation managers, but never selectable in `InventoryMovementResource`; all deliveries write through the service; cons: service must explicitly set the type

## Decision
Add `TYPE_OUT_DELIVERY = 'out_delivery'` to `InventoryMovement::typeOptions()` and `outgoingTypes()` only; omit it from `formTypeOptions()`. `DeliveryService::ship()` passes `'type' => TYPE_OUT_DELIVERY` to `StockMovementService::record()` along with `delivery_id`.

## Consequences
Manual inventory forms stay unchanged; audit trails always link movements back to a delivery document.