# Production Output Management

<cite>
**Referenced Files in This Document**
- [ProductionOutputService.php](file://app/Services/ProductionOutputService.php)
- [StockMovementService.php](file://app/Services/StockMovementService.php)
- [ProductionOutputReportService.php](file://app/Services/ProductionOutputReportService.php)
- [ProductionOutputReportExcelService.php](file://app/Services/ProductionOutputReportExcelService.php)
- [ProductionOutput.php](file://app/Filament/Pages/ProductionOutput.php)
- [ProductionOutputSummary.php](file://app/Filament/Pages/ProductionOutputSummary.php)
- [ProductionOutputForm.php](file://app/Livewire/ProductionOutputForm.php)
- [ProductionOutputReportPdfController.php](file://app/Http/Controllers/ProductionOutputReportPdfController.php)
- [ProductionOutputReportExcelController.php](file://app/Http/Controllers/ProductionOutputReportExcelController.php)
- [InventoryMovement.php](file://app/Models/InventoryMovement.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [ProductionSetting.php](file://app/Models/ProductionSetting.php)
- [Item.php](file://app/Models/Item.php)
- [Division.php](file://app/Models/Division.php)
- [web.php](file://routes/web.php)
- [production-output-summary.blade.php](file://resources/views/filament/pages/production-output-summary.blade.php)
</cite>

## Update Summary
**Changes Made**
- Updated item filtering behavior to enforce division-based scoping for production output recording.
- Added documentation for the new requirement that users must select a production division before selecting items.
- Enhanced material consumption logic documentation to reflect division-scoped item availability.
- Updated component analysis sections to document the division filtering implementation.
- Added troubleshooting guidance for division-related validation errors.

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
This document explains how production output is recorded, validated, reported, and exported in the application. Production output is not a separate ledger; it is an inventory movement with type `in_production`. The "Produksi" navigation group owns the recording surface, the per-division summary listing, batch realization pages, bill-of-materials composition, and production settings.

The key design principle is:
- Recording produces one or more `inventory_movements` rows.
- Division selection is required before item selection, scoping available items to those belonging to the selected division.
- When material consumption is enabled, each active component becomes an outgoing production movement linked to the output movement as its parent.
- Reporting surfaces read from `inventory_movements` filtered by `TYPE_IN_PRODUCTION`, grouped by division, item, batch, warehouse, and date range.

## Project Structure
The production output feature spans services, Filament pages, Livewire components, HTTP controllers, models, routes, and views.

```mermaid
graph TB
subgraph "User Interfaces"
AdminPage["Filament Page<br/>Hasil Produksi"]
SummaryPage["Filament Page<br/>Daftar Hasil Produksi"]
PublicForm["Livewire Form<br/>Catat Hasil Produksi"]
end
subgraph "Controllers"
PdfController["ProductionOutputReportPdfController"]
ExcelController["ProductionOutputReportExcelController"]
end
subgraph "Services"
OutputService["ProductionOutputService"]
MovementService["StockMovementService"]
ReportService["ProductionOutputReportService"]
ExcelService["ProductionOutputReportExcelService"]
end
subgraph "Data Layer"
MovementModel["InventoryMovement"]
BatchModel["ProductionBatch"]
SettingModel["ProductionSetting"]
ItemModel["Item"]
DivisionModel["Division"]
end
AdminPage --> OutputService
PublicForm --> OutputService
OutputService --> MovementService
MovementService --> MovementModel
MovementService --> BatchModel
MovementService --> SettingModel
SummaryPage --> ReportService
PdfController --> ReportService
ExcelController --> ReportService
ExcelController --> ExcelService
ReportService --> MovementModel
OutputService --> ItemModel
OutputService --> DivisionModel
```

**Diagram sources**
- [ProductionOutput.php:29-43](file://app/Filament/Pages/ProductionOutput.php#L29-L43)
- [ProductionOutputSummary.php:24-40](file://app/Filament/Pages/ProductionOutputSummary.php#L24-L40)
- [ProductionOutputForm.php:22-24](file://app/Livewire/ProductionOutputForm.php#L22-L24)
- [ProductionOutputReportPdfController.php:10-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L10-L28)
- [ProductionOutputReportExcelController.php:10-32](file://app/Http/Controllers/ProductionOutputReportExcelController.php#L10-L32)
- [ProductionOutputService.php:15-19](file://app/Services/ProductionOutputService.php#L15-L19)
- [StockMovementService.php:18-25](file://app/Services/StockMovementService.php#L18-L25)
- [ProductionOutputReportService.php:18-23](file://app/Services/ProductionOutputReportService.php#L18-L23)
- [ProductionOutputReportExcelService.php:14-19](file://app/Services/ProductionOutputReportExcelService.php#L14-L19)
- [InventoryMovement.php:30-45](file://app/Models/InventoryMovement.php#L30-L45)
- [ProductionBatch.php:24-35](file://app/Models/ProductionBatch.php#L24-L35)
- [ProductionSetting.php:9-14](file://app/Models/ProductionSetting.php#L9-L14)
- [Item.php:42-45](file://app/Models/Item.php#L42-L45)
- [Division.php:12-15](file://app/Models/Division.php#L12-L15)

**Section sources**
- [ProductionOutput.php:29-43](file://app/Filament/Pages/ProductionOutput.php#L29-L43)
- [ProductionOutputSummary.php:24-40](file://app/Filament/Pages/ProductionOutputSummary.php#L24-L40)
- [ProductionOutputForm.php:22-24](file://app/Livewire/ProductionOutputForm.php#L22-L24)
- [web.php:16-18](file://routes/web.php#L16-L18)

## Core Components
| Component | Responsibility | Key Behavior |
|---|---|---|
| `ProductionOutputService` | Validates production items, resolves per-division production settings, previews required materials, and records production output. | Uses `effectiveSetting()` to merge default and division-specific settings; delegates actual stock changes to `StockMovementService::recordProductionOutput()`. |
| `StockMovementService` | Low-level inventory movement persistence and balance updates. | `recordProductionOutput()` creates the incoming production movement and optional outgoing component movements under a parent-child relationship. |
| `ProductionOutput` (Filament page) | Admin form for recording one production output at a time. | Shows effective warehouse/batch configuration, material preview, and success notification. Requires division selection first. |
| `ProductionOutputForm` (Livewire) | Public multi-line production output form. | Validates multiple lines, prevents duplicate items, enforces missing production settings, and records all lines inside a database transaction. Requires division selection before item selection. |
| `ProductionOutputSummary` (Filament page) | Per-division reporting surface over `inventory_movements`. | Filters by division, batch, warehouse, date range, and search; computes per-division totals using the current table query. |
| `ProductionOutputReportService` | Builds report data for PDF and Excel exports. | Applies the same filters used by the summary table and groups results by division and item. |
| `ProductionOutputReportPdfController` | Streams a landscape A4 PDF report. | Passes user name into the report view. |
| `ProductionOutputReportExcelService` | Writes a structured XLSX report. | Produces division recap, grand total per item, and detailed movements with formatted cells. |
| `InventoryMovement` | Central movement model. | Defines `TYPE_IN_PRODUCTION` and relationships to item, warehouse, production batch, and child movements. |
| `ProductionBatch` | Tracks planned production batches. | Provides selectable options, validation, and links to movements. |
| `ProductionSetting` | Stores default and per-division production configuration. | Resolves material warehouse, output warehouse, and production batch. |
| `Item` | Product and semi-material definition. | Links to division through `division_id` field and provides base unit of measure relationships. |
| `Division` | Organizational unit for production tracking. | Contains active divisions that scope available production items. |

**Section sources**
- [ProductionOutputService.php:15-211](file://app/Services/ProductionOutputService.php#L15-L211)
- [StockMovementService.php:18-279](file://app/Services/StockMovementService.php#L18-L279)
- [ProductionOutput.php:29-346](file://app/Filament/Pages/ProductionOutput.php#L29-L346)
- [ProductionOutputForm.php:22-459](file://app/Livewire/ProductionOutputForm.php#L22-L459)
- [ProductionOutputSummary.php:24-243](file://app/Filament/Pages/ProductionOutputSummary.php#L24-L243)
- [ProductionOutputReportService.php:18-181](file://app/Services/ProductionOutputReportService.php#L18-L181)
- [ProductionOutputReportExcelService.php:14-320](file://app/Services/ProductionOutputReportExcelService.php#L14-L320)
- [InventoryMovement.php:30-109](file://app/Models/InventoryMovement.php#L30-L109)
- [ProductionBatch.php:24-125](file://app/Models/ProductionBatch.php#L24-L125)
- [ProductionSetting.php:9-103](file://app/Models/ProductionSetting.php#L9-L103)
- [Item.php:42-179](file://app/Models/Item.php#L42-L179)
- [Division.php:12-32](file://app/Models/Division.php#L12-L32)

## Architecture Overview
Production output flows through three layers with enhanced division-based item filtering:
1. **Interface layer**: Filament pages and Livewire forms collect user input, requiring division selection before item selection.
2. **Service layer**: `ProductionOutputService` validates business rules and delegates stock changes to `StockMovementService`.
3. **Persistence layer**: `StockMovementService` writes `inventory_movements` and updates `inventory_balances`.

```mermaid
sequenceDiagram
participant User as "User"
participant AdminPage as "ProductionOutput Page"
participant Livewire as "ProductionOutputForm"
participant Service as "ProductionOutputService"
participant Movement as "StockMovementService"
participant DB as "Database"
User->>AdminPage : Select division first
AdminPage->>AdminPage : Validate division selection
AdminPage->>Service : record(divisionId, itemId, quantity)
Service->>Service : effectiveSetting(divisionId)
Service->>Movement : recordProductionOutput(attributes)
Movement->>DB : Create IN_PRODUCTION movement
Movement->>DB : Create OUT_PRODUCTION movements for components
Movement-->>Service : InventoryMovement
Service-->>AdminPage : Success result
AdminPage-->>User : Notification
User->>Livewire : Select division, then submit multiple lines
Livewire->>Livewire : Filter items by division
Livewire->>Service : record(...) per line
Service->>Movement : recordProductionOutput(...)
Movement->>DB : Transactional write
Livewire-->>User : Recorded movement list
```

**Diagram sources**
- [ProductionOutput.php:152-185](file://app/Filament/Pages/ProductionOutput.php#L152-L185)
- [ProductionOutputForm.php:117-179](file://app/Livewire/ProductionOutputForm.php#L117-L179)
- [ProductionOutputService.php:130-201](file://app/Services/ProductionOutputService.php#L130-L201)
- [StockMovementService.php:202-279](file://app/Services/StockMovementService.php#L202-L279)

## Detailed Component Analysis

### Production Output Recording Flow
Recording a production output follows a strict validation and configuration resolution path with enhanced division-based item filtering before any stock is changed.

```mermaid
flowchart TD
Start(["Record Input"]) --> SelectDivision["Select production division"]
SelectDivision --> ValidateQuantity["Validate quantity > 0"]
ValidateQuantity --> LoadItems["Load items scoped by division"]
LoadItems --> HasComponents{"Has active components?"}
HasComponents --> |No| ErrorNoComponents["Throw validation error"]
HasComponents --> ResolveSettings["Resolve effective production settings"]
ResolveSettings --> CheckOutputWarehouse{"Output warehouse set?"}
CheckOutputWarehouse --> |No| ErrorMissingOutput["Throw missing output warehouse error"]
CheckOutputWarehouse --> CheckMaterialWarehouse{"Consume materials and material warehouse set?"}
CheckMaterialWarehouse --> |No| ErrorMissingMaterial["Throw missing material warehouse error"]
CheckMaterialWarehouse --> CheckBatch{"Production batch set?"}
CheckBatch --> |No| ErrorMissingBatch["Throw missing batch error"]
CheckBatch --> ValidateBatch["Validate selectable batch"]
ValidateBatch --> DelegateToMovement["Delegate to StockMovementService"]
DelegateToMovement --> End(["Return InventoryMovement"])
ErrorNoComponents --> End
ErrorMissingOutput --> End
ErrorMissingMaterial --> End
ErrorMissingBatch --> End
```

**Diagram sources**
- [ProductionOutputService.php:130-201](file://app/Services/ProductionOutputService.php#L130-L201)
- [StockMovementService.php:202-279](file://app/Services/StockMovementService.php#L202-L279)

#### Validation Rules
- Quantity must be greater than zero.
- Division must be selected before item selection.
- Item must exist, belong to the selected division, and have at least one active component.
- Division-specific or default production settings must provide:
  - Output warehouse.
  - Material warehouse when consuming materials.
  - Production batch.
- Batch must exist and not be cancelled.

**Section sources**
- [ProductionOutputService.php:130-201](file://app/Services/ProductionOutputService.php#L130-L201)
- [ProductionBatch.php:94-115](file://app/Models/ProductionBatch.php#L94-L115)

### Effective Production Settings
Production settings support default values and per-division overrides. The service merges them so callers always receive a consistent structure.

```mermaid
classDiagram
class ProductionSetting {
+int|null division_id
+int|null material_warehouse_id
+int|null output_warehouse_id
+string|null production_batch_id
+resolveFor(divisionId)
+forDivision(divisionId)
+mapByDivision()
}
class ProductionOutputService {
+effectiveSetting(divisionId) array
+itemsWithCompositionQuery() Builder
+materialPreview(item, quantity, warehouseId) array
+record(divisionId, itemId, quantity, occurredAt, note, consumeMaterials) InventoryMovement
}
ProductionOutputService --> ProductionSetting : "reads default and division override"
```

**Diagram sources**
- [ProductionSetting.php:9-103](file://app/Models/ProductionSetting.php#L9-L103)
- [ProductionOutputService.php:46-74](file://app/Services/ProductionOutputService.php#L46-L74)

**Section sources**
- [ProductionOutputService.php:46-74](file://app/Services/ProductionOutputService.php#L46-L74)
- [ProductionSetting.php:18-50](file://app/Models/ProductionSetting.php#L18-L50)

### Division-Based Item Filtering
**Updated** The system now requires users to select a production division before selecting items. Items are filtered to only show those belonging to the selected division and having active components.

- `recordableItems()` returns items scoped to the selected division with active components.
- `searchItems()` applies the same division filter during item search functionality.
- `recordableItemRule()` validates that selected items belong to the chosen division.
- Changing division clears existing lines because production output belongs to one division.

```mermaid
flowchart TD
Start(["Item Selection"]) --> CheckDivision{"Division selected?"}
CheckDivision --> |No| EmptyList["Return empty item list"]
CheckDivision --> |Yes| QueryItems["Query items with active components"]
QueryItems --> ApplyDivisionFilter["Apply division_id filter"]
ApplyDivisionFilter --> LoadBalances["Load balances for component items"]
LoadBalances --> ComputeRows["Compute required, on_hand, shortage"]
ComputeRows --> ReturnPreview["Return preview rows"]
EmptyList --> End(["End"])
ReturnPreview --> End
```

**Diagram sources**
- [ProductionOutputForm.php:290-303](file://app/Livewire/ProductionOutputForm.php#L290-L303)
- [ProductionOutputForm.php:308-328](file://app/Livewire/ProductionOutputForm.php#L308-L328)
- [ProductionOutputForm.php:330-356](file://app/Livewire/ProductionOutputForm.php#L330-L356)

**Section sources**
- [ProductionOutputForm.php:53-93](file://app/Livewire/ProductionOutputForm.php#L53-93)
- [ProductionOutputForm.php:290-356](file://app/Livewire/ProductionOutputForm.php#L290-L356)

### Material Preview and Consumption
Before recording, the system can show which materials will be consumed and whether current stock is sufficient. Division selection affects material consumption logic by determining which items are available for production.

- `itemsWithCompositionQuery()` returns stockable, non-variant items that have active components.
- `materialPreview()` calculates required quantities based on active components and compares them against the selected material warehouse.
- `recordProductionOutput()` performs the real stock check and creates outgoing component movements only when components are active, a batch is present, and consumption is enabled.

```mermaid
flowchart TD
Start(["Material Preview"]) --> CheckQuantity["Check quantity > 0"]
CheckQuantity --> LoadComponents["Load active components"]
LoadComponents --> EmptyComponents{"Any active components?"}
EmptyComponents --> |No| NoPreview["Return empty preview"]
EmptyComponents --> LoadBalances["Load balances for component items"]
LoadBalances --> ComputeRows["Compute required, on_hand, shortage"]
ComputeRows --> ReturnPreview["Return preview rows"]
NoPreview --> End(["End"])
ReturnPreview --> End
```

**Diagram sources**
- [ProductionOutputService.php:25-31](file://app/Services/ProductionOutputService.php#L25-L31)
- [ProductionOutputService.php:82-121](file://app/Services/ProductionOutputService.php#L82-L121)
- [StockMovementService.php:212-279](file://app/Services/StockMovementService.php#L212-L279)

**Section sources**
- [ProductionOutputService.php:25-121](file://app/Services/ProductionOutputService.php#L25-L121)
- [StockMovementService.php:202-279](file://app/Services/StockMovementService.php#L202-L279)

### Inventory Movement Model
`InventoryMovement` is the central record for all stock changes. Production output uses `TYPE_IN_PRODUCTION`; automatic material consumption uses `TYPE_OUT_PRODUCTION` and links child movements to the parent output movement.

```mermaid
classDiagram
class InventoryMovement {
+string type
+string item_id
+string warehouse_id
+float quantity
+string production_batch_id
+datetime occurred_at
+string reference
+string note
+item()
+warehouse()
+productionBatch()
+parentMovement()
+childMovements()
}
class ProductionBatch {
+string batch_code
+string status
+movements()
}
InventoryMovement --> ProductionBatch : "belongs to"
InventoryMovement --> InventoryMovement : "parent_movement_id"
```

**Diagram sources**
- [InventoryMovement.php:30-109](file://app/Models/InventoryMovement.php#L30-L109)
- [ProductionBatch.php:117-125](file://app/Models/ProductionBatch.php#L117-L125)

**Section sources**
- [InventoryMovement.php:30-109](file://app/Models/InventoryMovement.php#L30-L109)
- [StockMovementService.php:260-279](file://app/Services/StockMovementService.php#L260-L279)

### Filament Pages
#### Hasil Produksi
The admin page provides a single-record form with live field behavior:
- Division selection determines effective production settings and scopes available items.
- Item selection is limited to items with active components that belong to the selected division.
- Material preview shows required materials, current stock, and shortages.
- Saving calls `ProductionOutputService::record()` and displays a success notification.

**Section sources**
- [ProductionOutput.php:55-149](file://app/Filament/Pages/ProductionOutput.php#L55-L149)
- [ProductionOutput.php:152-185](file://app/Filament/Pages/ProductionOutput.php#L152-L185)
- [ProductionOutput.php:215-316](file://app/Filament/Pages/ProductionOutput.php#L215-L316)

#### Daftar Hasil Produksi
The summary page is a production reporting surface over `inventory_movements`:
- It filters by division, batch, warehouse, date range, and search.
- It groups totals by division using the currently filtered table query.
- It exposes PDF and Excel export actions that reuse the same filters.

**Section sources**
- [ProductionOutputSummary.php:42-101](file://app/Filament/Pages/ProductionOutputSummary.php#L42-L101)
- [ProductionOutputSummary.php:103-209](file://app/Filament/Pages/ProductionOutputSummary.php#L103-L209)
- [ProductionOutputSummary.php:217-241](file://app/Filament/Pages/ProductionOutputSummary.php#L217-L241)
- [production-output-summary.blade.php:1-29](file://resources/views/filament/pages/production-output-summary.blade.php#L1-L29)

### Livewire Public Form
**Updated** The public form now enforces division-based item filtering throughout the production output workflow:

The public form supports multiple production lines in one submission with enhanced division scoping:
- Changing division clears existing lines because production output belongs to one division.
- Items are filtered to only show those belonging to the selected division and having active components.
- Duplicate items across lines are rejected.
- Missing production settings are validated before saving.
- All lines are recorded inside a database transaction.
- After submission, recorded movements are reloaded with their child movements.

**Section sources**
- [ProductionOutputForm.php:53-93](file://app/Livewire/ProductionOutputForm.php#L53-L93)
- [ProductionOutputForm.php:117-179](file://app/Livewire/ProductionOutputForm.php#L117-L179)
- [ProductionOutputForm.php:200-236](file://app/Livewire/ProductionOutputForm.php#L200-L236)
- [ProductionOutputForm.php:238-285](file://app/Livewire/ProductionOutputForm.php#L238-L285)
- [ProductionOutputForm.php:290-356](file://app/Livewire/ProductionOutputForm.php#L290-L356)
- [ProductionOutputForm.php:376-459](file://app/Livewire/ProductionOutputForm.php#L376-L459)

### Reports and Exports
Both PDF and Excel reports use the same filter contract:
- Division
- Production batch
- Warehouse
- From/until dates
- Search term

```mermaid
sequenceDiagram
participant Summary as "ProductionOutputSummary"
participant Pdf as "ProductionOutputReportPdfController"
participant Excel as "ProductionOutputReportExcelController"
participant Report as "ProductionOutputReportService"
participant ExcelWriter as "ProductionOutputReportExcelService"
Summary->>Pdf : GET /report?filters...
Pdf->>Report : build(filters)
Report-->>Pdf : report data
Pdf-->>Summary : PDF stream
Summary->>Excel : GET /excel?filters...
Excel->>Report : build(filters)
Report-->>Excel : report data
Excel->>ExcelWriter : write(report)
ExcelWriter-->>Excel : XLSX stream
Excel-->>Summary : Excel download
```

**Diagram sources**
- [ProductionOutputSummary.php:72-86](file://app/Filament/Pages/ProductionOutputSummary.php#L72-L86)
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)
- [ProductionOutputReportExcelController.php:12-32](file://app/Http/Controllers/ProductionOutputReportExcelController.php#L12-L32)
- [ProductionOutputReportService.php:82-131](file://app/Services/ProductionOutputReportService.php#L82-L131)
- [ProductionOutputReportExcelService.php:117-139](file://app/Services/ProductionOutputReportExcelService.php#L117-L139)

**Section sources**
- [ProductionOutputReportService.php:23-67](file://app/Services/ProductionOutputReportService.php#L23-L67)
- [ProductionOutputReportService.php:82-131](file://app/Services/ProductionOutputReportService.php#L82-L131)
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)
- [ProductionOutputReportExcelController.php:12-32](file://app/Http/Controllers/ProductionOutputReportExcelController.php#L12-L32)
- [ProductionOutputReportExcelService.php:145-185](file://app/Services/ProductionOutputReportExcelService.php#L145-L185)
- [ProductionOutputReportExcelService.php:191-283](file://app/Services/ProductionOutputReportExcelService.php#L191-L283)

## Dependency Analysis
The production output subsystem has clear separation between UI, service logic, and persistence with enhanced division-based filtering.

```mermaid
graph LR
AdminPage["ProductionOutput Page"] --> OutputService["ProductionOutputService"]
PublicForm["ProductionOutputForm"] --> OutputService
OutputService --> MovementService["StockMovementService"]
MovementService --> MovementModel["InventoryMovement"]
MovementService --> BatchModel["ProductionBatch"]
MovementService --> BalanceModel["InventoryBalance"]
SummaryPage["ProductionOutputSummary"] --> ReportService["ProductionOutputReportService"]
PdfController["ProductionOutputReportPdfController"] --> ReportService
ExcelController["ProductionOutputReportExcelController"] --> ReportService
ExcelController --> ExcelService["ProductionOutputReportExcelService"]
OutputService --> ItemModel["Item"]
OutputService --> DivisionModel["Division"]
```

**Diagram sources**
- [ProductionOutput.php:9-27](file://app/Filament/Pages/ProductionOutput.php#L9-L27)
- [ProductionOutputForm.php:5-16](file://app/Livewire/ProductionOutputForm.php#L5-L16)
- [ProductionOutputService.php:5-13](file://app/Services/ProductionOutputService.php#L5-L13)
- [StockMovementService.php:5-16](file://app/Services/StockMovementService.php#L5-L16)
- [ProductionOutputSummary.php:5-22](file://app/Filament/Pages/ProductionOutputSummary.php#L5-L22)
- [ProductionOutputReportPdfController.php:5-8](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L5-L8)
- [ProductionOutputReportExcelController.php:5-8](file://app/Http/Controllers/ProductionOutputReportExcelController.php#L5-L8)
- [Item.php:42-45](file://app/Models/Item.php#L42-L45)
- [Division.php:12-15](file://app/Models/Division.php#L12-L15)

Key coupling observations:
- `ProductionOutputService` depends on `StockMovementService` rather than writing directly to the database.
- `StockMovementService` encapsulates both movement creation and balance updates, keeping inventory consistency centralized.
- Report controllers depend on `ProductionOutputReportService`, not on UI state.
- Filament pages and Livewire components share the same business rule source: `ProductionOutputService`.
- Item selection is now strictly scoped to the selected division throughout the workflow.

**Section sources**
- [ProductionOutputService.php:15-19](file://app/Services/ProductionOutputService.php#L15-L19)
- [StockMovementService.php:25-64](file://app/Services/StockMovementService.php#L25-L64)
- [ProductionOutputReportService.php:18-23](file://app/Services/ProductionOutputReportService.php#L18-L23)

## Performance Considerations
- **Eager loading**: The summary table and report queries eager load `item.division`, `item.baseUom`, `warehouse`, and `productionBatch` to avoid N+1 queries.
- **Filtered aggregation**: Division summaries in the summary page reuse the filtered table query instead of building a second independent query.
- **Pagination**: The summary table paginates at 25, 50, and 100 rows.
- **Transaction safety**: Both the Livewire form and stock movement operations wrap writes in transactions to prevent partial state.
- **Locking**: Balance updates use row locking to protect concurrent stock changes.
- **Report streaming**: Excel export streams rows rather than holding large structures in memory unnecessarily.
- **Division scoping**: Item queries apply division filters early to reduce result sets and improve performance.

## Troubleshooting Guide
| Symptom | Likely Cause | Resolution |
|---|---|---|
| Cannot record production output | Missing output warehouse, material warehouse, or production batch in production settings | Configure Pengaturan Produksi for the selected division or default settings. |
| Item cannot be selected | Item does not have active components, is not stockable, or does not belong to selected division | Add active components in Komposisi Barang, ensure the item is stockable, and verify it belongs to the selected division. |
| Material shortage error during recording | Insufficient stock in the material warehouse | Increase stock or disable material consumption if appropriate. |
| Duplicate item error in public form | Same item selected in multiple lines | Remove duplicate lines or consolidate into one line. |
| Division setting error in public form | Required production settings are missing for the selected division | Complete Pengaturan Produksi for the division. |
| No data in summary or reports | Filters exclude all movements | Clear or adjust division, batch, warehouse, date range, or search filters. |
| Cancelled batch cannot be selected | Batch status is cancelled | Use a running or completed batch, or create a new batch. |
| **New: Item selection blocked** | Division not selected or item doesn't belong to selected division | Select a production division first, then choose items that belong to that division. |
| **New: "Barang tidak tersedia pada divisi terpilih"** | Selected item doesn't match the chosen division | Choose items from the dropdown that appear for the selected division. |

**Section sources**
- [ProductionOutputService.php:138-182](file://app/Services/ProductionOutputService.php#L138-L182)
- [ProductionOutputForm.php:117-179](file://app/Livewire/ProductionOutputForm.php#L117-L179)
- [ProductionOutputForm.php:386-405](file://app/Livewire/ProductionOutputForm.php#L386-L405)
- [ProductionOutputForm.php:330-356](file://app/Livewire/ProductionOutputForm.php#L330-L356)
- [ProductionBatch.php:94-115](file://app/Models/ProductionBatch.php#L94-L115)
- [StockMovementService.php:242-258](file://app/Services/StockMovementService.php#L242-L258)

## Conclusion
Production output in this application is intentionally simple and audit-friendly with enhanced division-based control:
- Recording produces `inventory_movements` with type `in_production`.
- Division selection is required before item selection, ensuring proper organizational scoping.
- Automatic material consumption creates related outgoing movements linked by parent-child relationships.
- Configuration is driven by default and per-division production settings.
- Reporting surfaces read from the same movement ledger, ensuring consistency between recording and analysis.
- PDF and Excel exports reuse the same filter contract as the summary table, making operational reporting predictable and traceable.
- Division-based item filtering ensures that production outputs are properly attributed to the correct organizational units.