---
kind: design
name: Surat Jalan (delivery note) PDF is generated from the existing Delivery model, not a new document entity
source: session
category: adr
---

# Surat Jalan (delivery note) PDF is generated from the existing Delivery model, not a new document entity

_Source: coding plans from commit period c841ed2 → 2e6c58e — records intent at planning time; the implementation may lag or differ._

**Status:** accepted

## Context
After a delivery is shipped, operators need a printable A4 delivery note showing the saved delivery number, origin warehouse, recipient, line items with quantities and UoM, and notes. Introducing a separate document model would duplicate data already present on `deliveries`.

## Decision drivers
- no schema churn
- print only shipped documents
- brand consistency with existing item-request PDF

## Considered options
- **New `DeliveryNote` model + migration** _(rejected)_ — pros: explicit print artifact; cons: data duplication; extra migration; sync between delivery and note
- **Invokable controller rendering a Blade view over the existing `Delivery`** — pros: zero migrations; uses loaded `warehouse`, `lines.item.baseUom`, `shipper`, `creator`; route gated by Filament auth middleware; visible only when `isShipped()`; cons: PDF generation lives outside Filament resources

## Decision
Register an invokable `DeliveryPdfController` under Filament's authenticated routes (`/admin/pengiriman/{delivery}/surat-jalan`) that loads missing relations and renders `pdf.delivery-note` via `barryvdh/laravel-dompdf` on A4 paper. The blade template follows the item-request document style and shows sender signature filled from `shipper ?? creator`; recipient signature remains blank.

## Consequences
Only shipped deliveries expose the print action. Adding fields like driver, vehicle, or recipient address later requires extending the `deliveries` table and the blade template — no model change needed.