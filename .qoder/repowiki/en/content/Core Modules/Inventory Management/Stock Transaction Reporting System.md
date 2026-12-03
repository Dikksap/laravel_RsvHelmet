# Stock Transaction Reporting System

<cite>
**Referenced Files in This Document**   
- [StockTransactionReportPdfController.php](file://app/Http/Controllers/StockTransactionReportPdfController.php)
- [StockTransactionReportExcelController.php](file://app/Http/Controllers/StockTransactionReportExcelController.php)
- [StockTransactionReportService.php](file://app/Services/StockTransactionReportService.php)
- [StockTransactionReportExcelService.php](file://app/Services/StockTransactionReportExcelService.php)
- [stock-transaction-report.blade.php](file://resources/views/pdf/stock-transaction-report.blade.php)
- [InventoryMovement.php](file://app/Models/InventoryMovement.php)
- [ListInventoryMovements.php](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php)
- [AdminPanelProvider.php](file://app/Providers/Filament/AdminPanelProvider.php)
</cite>

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Core Components](#core-components)
4. [Architecture Overview](#architecture-overview)
5. [Detailed Component Analysis](#detailed-component-analysis)
6. [Dependency Analysis](#dependency-analysis)
7. [Performance Considerations](#performance-considerations)
8. [Troubleshooting Guide](#troubleshooting-guide)
9. [Conclusion](#conclusion)

## Introduction
This document explains the Stock Transaction Reporting System used to generate printable and downloadable reports from inventory movements. The system supports filtering by division, transaction type, warehouse, item, vendor, production batch, date range, and free-text search. It produces two output formats:

- A landscape A4 PDF report rendered through a Blade view.
- An Excel workbook written with OpenSpout.

The reporting surface is exposed inside the Filament admin panel as actions on the Inventory Movements list page. Both outputs share the same data pipeline: controllers extract query parameters, the report service builds filtered movement records and summaries, and the presentation layer renders or writes the final file.

## Project Structure
The stock transaction reporting feature spans controllers, services, a Blade view, the inventory movement model, and Filament integration.

```mermaid
graph TB
UI["Filament ListInventoryMovements<br/>Cetak laporan / Ekspor Excel"] --> Routes["AdminPanelProvider routes<br/>laporan/transaksi-stok<br/>laporan/transaksi-stok/excel"]
Routes --> PdfCtrl["StockTransactionReportPdfController"]
Routes --> ExcelCtrl["StockTransactionReportExcelController"]
PdfCtrl --> ReportSvc["StockTransactionReportService::build()"]
ExcelCtrl --> ReportSvc
ReportSvc --> Model["InventoryMovement"]
PdfCtrl --> View["pdf.stock-transaction-report.blade.php"]
ExcelCtrl --> ExcelSvc["StockTransactionReportExcelService::write()"]
```

**Diagram sources**
- [AdminPanelProvider.php:77-88](file://app/Providers/Filament/AdminPanelProvider.php#L77-L88)
- [StockTransactionReportPdfController.php:10-31](file://app/Http/Controllers/StockTransactionReportPdfController.php#L10-L31)
- [StockTransactionReportExcelController.php:10-36](file://app/Http/Controllers/StockTransactionReportExcelController.php#L10-L36)
- [StockTransactionReportService.php:25-121](file://app/Services/StockTransactionReportService.php#L25-L121)
- [stock-transaction-report.blade.php:1-403](file://resources/views/pdf/stock-transaction-report.blade.php#L1-L403)
- [StockTransactionReportExcelService.php:117-141](file://app/Services/StockTransactionReportExcelService.php#L117-L141)
- [InventoryMovement.php:30-234](file://app/Models/InventoryMovement.php#L30-L234)

**Section sources**
- [AdminPanelProvider.php:77-88](file://app/Providers/Filament/AdminPanelProvider.php#L77-L88)
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)

## Core Components
The reporting system is composed of five main parts:

| Component | Responsibility | Key Behavior |
|---|---|---|
| `StockTransactionReportPdfController` | Handles PDF generation requests | Reads query filters, calls the report builder, adds the current user name, and streams an A4 landscape PDF. |
| `StockTransactionReportExcelController` | Handles Excel export requests | Reads the same query filters, calls the report builder, and streams an `.xlsx` file. |
| `StockTransactionReportService` | Builds report data | Applies filters to `InventoryMovement`, loads related entities, computes summaries, and returns a structured report array. |
| `StockTransactionReportExcelService` | Writes Excel rows | Converts the report array into styled OpenSpout rows, including metadata, type summary, warehouse summary, detail rows, and footer. |
| `pdf.stock-transaction-report.blade.php` | Renders the PDF | Displays company header, period, filter metadata, summaries, movement details, totals, and print footer. |

**Section sources**
- [StockTransactionReportPdfController.php:10-31](file://app/Http/Controllers/StockTransactionReportPdfController.php#L10-L31)
- [StockTransactionReportExcelController.php:10-36](file://app/Http/Controllers/StockTransactionReportExcelController.php#L10-L36)
- [StockTransactionReportService.php:15-121](file://app/Services/StockTransactionReportService.php#L15-L121)
- [StockTransactionReportExcelService.php:14-141](file://app/Services/StockTransactionReportExcelService.php#L14-L141)
- [stock-transaction-report.blade.php:11-403](file://resources/views/pdf/stock-transaction-report.blade.php#L11-L403)

## Architecture Overview
The request flow is intentionally thin at the controller layer. Controllers do not implement business logic; they forward query parameters to the report service and then render or stream the result.

```mermaid
sequenceDiagram
participant User as "Admin User"
participant Filament as "ListInventoryMovements"
participant Router as "AdminPanelProvider"
participant Controller as "StockTransactionReport*Controller"
participant Service as "StockTransactionReportService"
participant Model as "InventoryMovement"
participant Renderer as "Blade/OpenSpout"
User->>Filament : Click "Cetak laporan" or "Ekspor Excel"
Filament->>Router : GET laporan/transaksi-stok{filters}
Router->>Controller : Invoke PDF or Excel controller
Controller->>Service : build(filters)
Service->>Model : Query with filters + relations
Model-->>Service : Collection of movements
Service-->>Controller : Report array
alt PDF route
Controller->>Renderer : Load Blade view with report
Renderer-->>User : Streamed PDF
else Excel route
Controller->>Renderer : Write OpenSpout rows
Renderer-->>User : Streamed XLSX
end
```

**Diagram sources**
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)
- [AdminPanelProvider.php:77-88](file://app/Providers/Filament/AdminPanelProvider.php#L77-L88)
- [StockTransactionReportPdfController.php:12-31](file://app/Http/Controllers/StockTransactionReportPdfController.php#L12-L31)
- [StockTransactionReportExcelController.php:12-36](file://app/Http/Controllers/StockTransactionReportExcelController.php#L12-L36)
- [StockTransactionReportService.php:25-121](file://app/Services/StockTransactionReportService.php#L25-L121)

## Detailed Component Analysis

### Request Entry Points and Routing
The stock transaction report routes are registered under authenticated admin routes:

- `GET laporan/transaksi-stok` → PDF controller.
- `GET laporan/transaksi-stok/excel` → Excel controller.

Both routes accept query parameters for division, transaction type, warehouse, item, vendor, production batch, date range, and search text.

The Filament list page exposes two header actions:

- **Cetak laporan**: Opens the PDF report URL in a new tab.
- **Ekspor Excel**: Downloads the Excel report using the same active filters.

The action methods collect table filters and search input, then pass them as named-route parameters.

**Section sources**
- [AdminPanelProvider.php:77-88](file://app/Providers/Filament/AdminPanelProvider.php#L77-L88)
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)

### PDF Controller
The PDF controller is a single-invokable controller that:

1. Accepts the HTTP request and injected `StockTransactionReportService`.
2. Extracts all supported query parameters.
3. Calls `$reports->build($filters)`.
4. Adds `generated_by` from the authenticated user when available.
5. Loads the Blade view `pdf.stock-transaction-report`.
6. Streams an A4 landscape PDF with a timestamped filename.

It does not validate filters beyond passing them through; validation is expected to be handled by the calling interface or upstream filters.

**Section sources**
- [StockTransactionReportPdfController.php:10-31](file://app/Http/Controllers/StockTransactionReportPdfController.php#L10-L31)

### Excel Controller
The Excel controller follows the same pattern as the PDF controller but delegates file writing to `StockTransactionReportExcelService`:

1. Extracts the same set of query parameters.
2. Calls `$reports->build($filters)`.
3. Adds `generated_by`.
4. Uses `response()->streamDownload()` to stream the Excel writer callback.
5. Sets the correct Excel content type and filename.

**Section sources**
- [StockTransactionReportExcelController.php:10-36](file://app/Http/Controllers/StockTransactionReportExcelController.php#L10-L36)

### Report Builder Service
`StockTransactionReportService` is the central data component. It provides:

- `query(array $filters)`: Returns an Eloquent builder for `InventoryMovement`.
- `build(array $filters)`: Executes the query and returns a structured report array.

#### Filter Application
The query applies optional filters:

| Filter | Database Effect |
|---|---|
| `division_id` | Filters through `item.division_id`. |
| `type` | Filters `inventory_movements.type`. |
| `warehouse_id` | Filters `inventory_movements.warehouse_id`. |
| `item_id` | Filters `inventory_movements.item_id`. |
| `vendor_id` | Filters `inventory_movements.vendor_id`. |
| `production_batch_id` | Filters `inventory_movements.production_batch_id`. |
| `from` | Filters `occurred_at >= from`. |
| `until` | Filters `occurred_at <= until`. |
| `search` | Searches item code/name, warehouse name, vendor name, and production batch code. |

The query also eagerly loads `item.division`, `item.baseUom`, `warehouse`, `productionBatch`, and `vendor` to avoid N+1 queries during rendering.

#### Report Array Shape
The `build` method returns:

| Key | Meaning |
|---|---|
| `movements` | Ordered collection of `InventoryMovement` records. |
| `types` | Per-transaction-type summary with incoming/outgoing quantities and count. |
| `warehouses` | Per-warehouse summary with incoming/outgoing quantities and count. |
| `total_incoming` | Sum of incoming quantities across all movements. |
| `total_outgoing` | Sum of outgoing quantities across all movements. |
| `movement_count` | Total number of returned movements. |
| `period` | Human-readable period label derived from `from` and `until`. |
| `filters` | Human-readable labels for each applied filter. |
| `generated_at` | Timestamp when the report was built. |

#### Incoming vs Outgoing Logic
Incoming types include purchase receipts, production output, transfer-in, and adjustment-in. Outgoing types include production consumption, other outflows, deliveries, transfer-out, and adjustment-out. The service uses `isIncoming()` to split totals and per-row display columns.

```mermaid
flowchart TD
Start(["build(filters)"]) --> Query["Query InventoryMovement with filters"]
Query --> GetRows["Load movements with relations"]
GetRows --> TypeSummary["Group by type<br/>Sum incoming/outgoing"]
GetRows --> WarehouseSummary["Group by warehouse<br/>Sum incoming/outgoing"]
TypeSummary --> Totals["Compute total_incoming / total_outgoing"]
WarehouseSummary --> Totals
Totals --> Labels["Resolve human-readable filter labels"]
Labels --> Return(["Return report array"])
```

**Diagram sources**
- [StockTransactionReportService.php:25-121](file://app/Services/StockTransactionReportService.php#L25-L121)
- [StockTransactionReportService.php:127-183](file://app/Services/StockTransactionReportService.php#L127-L183)
- [InventoryMovement.php:180-212](file://app/Models/InventoryMovement.php#L180-L212)

**Section sources**
- [StockTransactionReportService.php:15-121](file://app/Services/StockTransactionReportService.php#L15-L121)
- [StockTransactionReportService.php:127-260](file://app/Services/StockTransactionReportService.php#L127-L260)
- [InventoryMovement.php:35-53](file://app/Models/InventoryMovement.php#L35-L53)
- [InventoryMovement.php:124-217](file://app/Models/InventoryMovement.php#L124-L217)

### Excel Writer Service
`StockTransactionReportExcelService` converts the report array into an OpenSpout workbook. Its responsibilities include:

- Creating styled cells and styles for titles, metadata, section headers, numbers, dates, and footers.
- Writing a title block with company name, subtitle, report title, period, and filter metadata.
- Handling empty results with a localized message.
- Writing three sections:
  - Rekap per jenis transaksi.
  - Rekap per gudang.
  - Rincian transaksi stok.
- Adding a footer with print time, generated-by user, and formatted movement count.

The detail section maps each movement to row columns: sequence number, occurrence time, type label, division, item code, item name, warehouse, incoming quantity, outgoing quantity, unit of measure, and reference.

```mermaid
classDiagram
class StockTransactionReportExcelService {
-string QUANTITY_FORMAT
-string COUNT_FORMAT
-string DATE_FORMAT
-Style titleStyle
-Style mutedStyle
-Style metaLabelStyle
-Style metaValueStyle
-Style sectionStyle
-Style headerStyle
-Style dateStyle
-Style boldStyle
-Style wrapStyle
-Style quantityStyle
-Style quantityBoldStyle
-Style countStyle
-Style countBoldStyle
+__construct()
+write(report, filePath) void
-rows(report) Row[]
-typeSection(report) Row[]
-warehouseSection(report) Row[]
-detailSection(report) Row[]
-metaRow(label, value, style) Row
-headerRow(labels) Row
-footerText(report) string
}
```

**Diagram sources**
- [StockTransactionReportExcelService.php:19-112](file://app/Services/StockTransactionReportExcelService.php#L19-L112)
- [StockTransactionReportExcelService.php:117-331](file://app/Services/StockTransactionReportExcelService.php#L117-L331)

**Section sources**
- [StockTransactionReportExcelService.php:14-141](file://app/Services/StockTransactionReportExcelService.php#L14-L141)
- [StockTransactionReportExcelService.php:147-331](file://app/Services/StockTransactionReportExcelService.php#L147-L331)

### PDF Blade View
The Blade view renders the same logical structure as the Excel writer:

1. Company header with logo, company name, and product line.
2. Report title and period.
3. Filter metadata: division, transaction type, warehouse, item, vendor, production batch, record count, and optional search term.
4. Empty-state message when no movements match.
5. Summary tables:
   - Rekap per jenis transaksi.
   - Rekap per gudang.
6. Detail table with movement rows.
7. Grand totals for incoming and outgoing quantities.
8. Footer with print timestamp, optional generated-by user, and formatted movement count.

The view uses Laravel’s `Number` helper for locale-aware formatting and relies on the report service’s precomputed summaries rather than recomputing totals.

**Section sources**
- [stock-transaction-report.blade.php:1-403](file://resources/views/pdf/stock-transaction-report.blade.php#L1-L403)

### Inventory Movement Model
The `InventoryMovement` model defines the core domain concepts used by the reporting system:

- Type constants for purchases, production, delivery, transfers, and adjustments.
- Form and display options for transaction types.
- Classification helpers for incoming and outgoing types.
- Relationships to item, warehouse, production batch, stock opname, item request, delivery, vendor, parent movement, child movements, creator, and external synced items.
- Accessors such as `type_label` and `signed_quantity`.

Production output is recorded as an inventory movement with type `in_production`, so the stock transaction report naturally includes production output alongside purchases, transfers, deliveries, and adjustments.

```mermaid
classDiagram
class InventoryMovement {
+string type
+mixed item_id
+mixed warehouse_id
+decimal quantity
+mixed production_batch_id
+datetime occurred_at
+string? reference
+item() BelongsTo
+warehouse() BelongsTo
+productionBatch() BelongsTo
+incomingTypes() array
+outgoingTypes() array
+isIncoming() bool
+getTypeLabelAttribute() string
}
```

**Diagram sources**
- [InventoryMovement.php:30-64](file://app/Models/InventoryMovement.php#L30-L64)
- [InventoryMovement.php:66-119](file://app/Models/InventoryMovement.php#L66-L119)
- [InventoryMovement.php:124-217](file://app/Models/InventoryMovement.php#L124-L217)

**Section sources**
- [InventoryMovement.php:30-234](file://app/Models/InventoryMovement.php#L30-L234)

## Dependency Analysis
The reporting system has clear separation between request handling, data building, and presentation.

```mermaid
graph LR
AdminPanelProvider["AdminPanelProvider"] --> PdfController["StockTransactionReportPdfController"]
AdminPanelProvider --> ExcelController["StockTransactionReportExcelController"]
PdfController --> ReportService["StockTransactionReportService"]
ExcelController --> ReportService
ReportService --> InventoryMovement["InventoryMovement"]
PdfController --> BladeView["pdf.stock-transaction-report.blade.php"]
ExcelController --> ExcelService["StockTransactionReportExcelService"]
```

**Diagram sources**
- [AdminPanelProvider.php:77-88](file://app/Providers/Filament/AdminPanelProvider.php#L77-L88)
- [StockTransactionReportPdfController.php:5-31](file://app/Http/Controllers/StockTransactionReportPdfController.php#L5-L31)
- [StockTransactionReportExcelController.php:5-36](file://app/Http/Controllers/StockTransactionReportExcelController.php#L5-L36)
- [StockTransactionReportService.php:5-121](file://app/Services/StockTransactionReportService.php#L5-L121)
- [StockTransactionReportExcelService.php:5-141](file://app/Services/StockTransactionReportExcelService.php#L5-L141)
- [stock-transaction-report.blade.php:1-403](file://resources/views/pdf/stock-transaction-report.blade.php#L1-L403)
- [InventoryMovement.php:30-234](file://app/Models/InventoryMovement.php#L30-L234)

Key dependency observations:

- Controllers depend only on the report service and their respective renderer.
- The report service depends on Eloquent models and Laravel helpers.
- The Excel service depends on OpenSpout classes.
- The Blade view depends on the report array shape produced by the service.
- There is no circular dependency among these components.

**Section sources**
- [StockTransactionReportPdfController.php:5-31](file://app/Http/Controllers/StockTransactionReportPdfController.php#L5-L31)
- [StockTransactionReportExcelController.php:5-36](file://app/Http/Controllers/StockTransactionReportExcelController.php#L5-L36)
- [StockTransactionReportService.php:5-121](file://app/Services/StockTransactionReportService.php#L5-L121)
- [StockTransactionReportExcelService.php:5-141](file://app/Services/StockTransactionReportExcelService.php#L5-L141)

## Performance Considerations
- The report service eagerly loads related entities (`item.division`, `item.baseUom`, `warehouse`, `productionBatch`, `vendor`) to reduce N+1 queries during rendering.
- Filtering is applied directly in the database query where possible, especially for exact matches like type, warehouse, item, vendor, production batch, and date ranges.
- Search uses multiple `orWhereHas` clauses, which can become expensive on large datasets because it joins several related tables.
- Summaries are computed in PHP after loading the full movement collection. For very large result sets, this increases memory usage.
- The Excel writer streams rows through OpenSpout, which avoids loading the entire workbook into memory at once.
- The PDF renderer receives the full movement collection, so large reports may increase server memory and PDF generation time.

Recommended improvements if performance becomes an issue:

- Add database indexes on frequently filtered columns: `type`, `warehouse_id`, `item_id`, `vendor_id`, `production_batch_id`, `occurred_at`.
- Paginate or limit the detail section while keeping summary totals accurate.
- Precompute totals with grouped SQL queries instead of in-memory grouping for very large datasets.
- Cache expensive label lookups for divisions, warehouses, items, vendors, and batches when the same filters are reused.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide

### No Data Appears in Reports
Check the following:

1. Verify the active filters on the Filament list page.
2. Confirm that the selected division actually owns items linked to movements.
3. Check the date range; if both `from` and `until` are set, only matching `occurred_at` values will appear.
4. Ensure the search term matches one of the searchable fields: item code, item name, warehouse name, vendor name, or production batch code.

**Section sources**
- [ListInventoryMovements.php:52-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L52-L67)
- [StockTransactionReportService.php:25-80](file://app/Services/StockTransactionReportService.php#L25-L80)

### Wrong Incoming or Outgoing Totals
Verify the transaction type classification:

- Incoming types include purchase receipts, production output, transfer-in, and adjustment-in.
- Outgoing types include production consumption, other outflows, deliveries, transfer-out, and adjustment-out.
- The report uses `isIncoming()` to decide whether a movement contributes to incoming or outgoing columns.

If totals seem incorrect, inspect the movement’s `type` and confirm it belongs to the expected incoming or outgoing group.

**Section sources**
- [InventoryMovement.php:180-212](file://app/Models/InventoryMovement.php#L180-L212)
- [StockTransactionReportService.php:168-183](file://app/Services/StockTransactionReportService.php#L168-L183)

### Missing Related Names in Reports
The report resolves human-readable labels for division, warehouse, item, vendor, and production batch. If a label is missing or unexpected:

- Check whether the foreign key still points to a valid record.
- Confirm that the related entity exists and has the expected name or code.
- Remember that some labels fall back to null or default text when the referenced record is absent.

**Section sources**
- [StockTransactionReportService.php:215-260](file://app/Services/StockTransactionReportService.php#L215-L260)

### PDF or Excel File Does Not Download Correctly
For PDF:

- Confirm the route is accessible under authenticated admin routes.
- Check that the Blade view path `pdf.stock-transaction-report` exists.
- Verify that the PDF library is configured to stream the response.

For Excel:

- Confirm the route is accessible under authenticated admin routes.
- Check that the OpenSpout writer is able to write to the output stream.
- Verify the browser accepts the Excel content type.

**Section sources**
- [StockTransactionReportPdfController.php:26-31](file://app/Http/Controllers/StockTransactionReportPdfController.php#L26-L31)
- [StockTransactionReportExcelController.php:29-36](file://app/Http/Controllers/StockTransactionReportExcelController.php#L29-L36)

## Conclusion
The Stock Transaction Reporting System provides a consistent, filter-driven way to inspect inventory movements. Controllers remain thin, the report service centralizes filtering and summarization, and the presentation layer renders either a professional PDF or a structured Excel workbook. Because production output is stored as an inventory movement with type `in_production`, the stock transaction report serves as a unified ledger view across purchases, production, transfers, deliveries, stock opnames, and adjustments.