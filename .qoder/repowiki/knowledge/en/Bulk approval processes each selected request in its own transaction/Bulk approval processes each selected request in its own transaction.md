---
kind: design
name: Bulk approval processes each selected request in its own transaction
source: session
category: adr
---

# Bulk approval processes each selected request in its own transaction

_Source: coding plans from commit period 810f066 → 6d99d78 — records intent at planning time; the implementation may lag or differ._

## Context
The bulk approve action on Daftar Permintaan must handle multiple selected requests, some of which may fail validation (e.g. unmapped lines). A single surrounding transaction would roll back every successful request when one fails.

## Decision drivers
- partial success reporting
- idempotent per-request rollback
- no cross-request contamination

## Considered options
- **Single outer transaction around all approves** _(rejected)_ — pros: all-or-nothing guarantee; simpler error handling; cons: one failing request rolls back every other successfully approved request
- **Each ItemRequestService::approve() wrapped in its own DB transaction** — pros: failures are isolated and reported per request code; successes stay committed; failures collected into a persistent danger notification; cons: slightly more complex handler that loops over grouped records and aggregates errors

## Decision
Wrap each `ItemRequestService::approve()` call in its own transaction inside the bulk action handler; catch `ValidationException` per request, record `$code => message`, and continue processing remaining requests instead of halting.

## Consequences
Users can see exactly which request codes failed while others succeed. The handler must not call `$action->halt()` so partial commits survive. Failure messages are surfaced via a persistent danger notification listing each failing code.