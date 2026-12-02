---
kind: design
name: Public production output form reuses ProductionOutputService instead of duplicating stock logic
source: session
category: adr
---

# Public production output form reuses ProductionOutputService instead of duplicating stock logic

_Source: coding plans from commit period 337d900 → 656ee83 — records intent at planning time; the implementation may lag or differ._

## Context
A public (no-login) form at `/hasil-produksi` must record multiple production lines while keeping warehouse/batch resolution, material-cut toggling, and stock validation identical to the admin page.

## Decision drivers
- single source of truth for stock ledger writes
- avoid diverging business rules between admin and public entry points
- zero schema/migration cost

## Considered options
- **Reuse `ProductionOutputService::record()` from the public form** — pros: identical warehouse/batch/material logic; no new migration; one place to maintain stock rules; cons: public form depends on service contract; must pass division derived from item master
- **Implement a separate stock-writing path in the Livewire component** — pros: component owns its flow; cons: duplicates warehouse/batch/material-cut/validation logic; risk of drift between admin and public flows

## Decision
The public `ProductionOutputForm` calls `ProductionOutputService::record($divisionId, $itemId, $qty, $occurredAt, $noteText, $consumeMaterials)` per line, deriving `$divisionId` from `item.division_id`, so all stock, batch, and material-cut behaviour is shared with the admin page.

## Consequences
One consistent stock ledger implementation across both entry points. Public submissions write directly to the ledger (no approval queue); identity is captured only in the note (`created_by` stays null). The form is open to guests but gated by throttle `10/1min`, honeypot, and an active-composition catalogue filter.