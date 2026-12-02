# Specialized Production Pages

<cite>
**Referenced Files in This Document**   
- [BatchRealization.php](file://app/Filament/Pages/BatchRealization.php)
- [batch-realization.blade.php](file://resources/views/filament/pages/batch-realization.blade.php)
- [BatchRealizationDetail.php](file://app/Filament/Pages/BatchRealizationDetail.php)
- [batch-realization-detail.blade.php](file://resources/views/filament/pages/batch-realization-detail.blade.php)
- [BomBuilder.php](file://app/Filament/Pages/BomBuilder.php)
- [bom-builder.blade.php](file://resources/views/filament/pages/bom-builder.blade.php)
- [ProductionOutput.php](file://app/Filament/Pages/ProductionOutput.php)
- [production-output.blade.php](file://resources/views/filament/pages/production-output.blade.php)
- [ProductionOutputSummary.php](file://app/Filament/Pages/ProductionOutputSummary.php)
- [production-output-summary.blade.php](file://resources/views/filament/pages/production-output-summary.blade.php)
- [ProductionSettings.php](file://app/Filament/Pages/ProductionSettings.php)
- [production-settings.blade.php](file://resources/views/filament/pages/production-settings.blade.php)
- [ProductionOutputService.php](file://app/Services/ProductionOutputService.php)
- [ProductionSetting.php](file://app/Models/ProductionSetting.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [ItemComponent.php](file://app/Models/ItemComponent.php)
- [BomExplosionService.php](file://app/Services/BomExplosionService.php)
</cite>

## Update Summary
**Changes Made**   
- Added documentation for ProductionOutput page for recording finished goods production with division-aware warehouse selection
- Added documentation for ProductionSettings page for configuring production workflows at global and division-specific levels
- Added documentation for ProductionOutputSummary page for viewing production output by division
- Updated architecture diagrams to include new production workflow components
- Enhanced material requirement calculations section to cover automatic consumption calculation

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
This document explains five specialized production workflow pages that support the complete production lifecycle:

- **Batch Realization**: a summary report comparing planned versus realized production output per batch, including material shortage indicators.
- **Batch Realization Detail**: a detailed view for one production batch showing planned vs realized output and required vs used materials, with CSV export and print support.
- **BOM Builder**: an interactive Bill of Materials builder where users construct hierarchical item compositions, calculate material requirements, preview shopping lists, validate cycles, and persist component structures.
- **Production Output**: a form-based interface for recording finished goods production with division-aware warehouse selection and automatic material consumption calculation.
- **Production Settings**: a configuration page for setting up production workflows at global and division-specific levels using repeater components for managing complex multi-division environments.
- **Production Output Summary**: a reporting page showing production output grouped by division with filtering and aggregation capabilities.

These pages are Filament admin pages backed by Blade views and Laravel models. They integrate with inventory balances, inventory movements, warehouses, items, item components, divisions, and production settings to support production planning, execution tracking, completion reporting, and workflow configuration.

## Project Structure
The relevant code is organized into Filament pages, Blade views, Eloquent models, services, and supporting components:

```mermaid
graph TB
subgraph "Filament Pages"
BR["BatchRealization"]
BRD["BatchRealizationDetail"]
BOM["BomBuilder"]
PO["ProductionOutput"]
POS["ProductionOutputSummary"]
PS["ProductionSettings"]
end
subgraph "Views"
BRV["batch-realization.blade.php"]
BRDV["batch-realization-detail.blade.php"]
BOMV["bom-builder.blade.php"]
POV["production-output.blade.php"]
POSV["production-output-summary.blade.php"]
PSV["production-settings.blade.php"]
end
subgraph "Domain Models"
PB["ProductionBatch"]
IC["ItemComponent"]
PSM["ProductionSetting"]
DIV["Division"]
WH["Warehouse"]
end
subgraph "Services"
BES["BomExplosionService"]
POSVC["ProductionOutputService"]
SMS["StockMovementService"]
end
BR --> BRV
BRD --> BRDV
BOM --> BOMV
PO --> POV
POS --> POSV
PS --> PSV
BR --> PB
BRD --> PB
BOM --> IC
BES --> IC
PO --> POSVC
POSVC --> SMS
POSVC --> PSM
POSVC --> DIV
POSVC --> WH
PS --> PSM
```

**Diagram sources**
- [BatchRealization.php:19-110](file://app/Filament/Pages/BatchRealization.php#L19-L110)
- [BatchRealizationDetail.php:18-77](file://app/Filament/Pages/BatchRealizationDetail.php#L18-L77)
- [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42)
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [ProductionOutputSummary.php:23-192](file://app/Filament/Pages/ProductionOutputSummary.php#L23-L192)
- [ProductionSettings.php:23-239](file://app/Filament/Pages/ProductionSettings.php#L23-L239)
- [ProductionOutputService.php:15-207](file://app/Services/ProductionOutputService.php#L15-L207)
- [ProductionSetting.php:15-105](file://app/Models/ProductionSetting.php#L15-L105)

**Section sources**
- [BatchRealization.php:19-110](file://app/Filament/Pages/BatchRealization.php#L19-L110)
- [BatchRealizationDetail.php:18-77](file://app/Filament/Pages/BatchRealizationDetail.php#L18-L77)
- [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42)
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [ProductionOutputSummary.php:23-192](file://app/Filament/Pages/ProductionOutputSummary.php#L23-L192)
- [ProductionSettings.php:23-239](file://app/Filament/Pages/ProductionSettings.php#L23-L239)

## Core Components
- **BatchRealization** renders a table of production batches with planned quantity, actual output, material type count, and shortage badge. It provides actions to open the detail page or the standard batch view.
- **BatchRealizationDetail** loads a single batch with related items, materials, movements, warehouses, and creator. It computes output realizations and material realizations, then exposes them to the Blade view for display and CSV export.
- **BomBuilder** provides an interactive BOM editor with a library of stockable items, template reuse, drag-and-drop tree editing, cost summaries, shopping list calculation against inventory balances, cycle validation, and persistence to `ItemComponent`.
- **ProductionOutput** provides a form-based interface for recording finished goods production. It features division-aware warehouse selection, automatic material consumption calculation, real-time previews of material requirements, and integration with production settings for determining which warehouses and batches to use.
- **ProductionSettings** manages production workflow configuration through a dual-layer approach: global default settings and division-specific overrides. It uses repeater components to efficiently manage multiple divisions and validates that all required fields are properly configured.
- **ProductionOutputSummary** displays production output records grouped by division with filtering capabilities, date range selection, and aggregated statistics showing total quantities and movement counts per division.

**Section sources**
- [BatchRealization.php:35-110](file://app/Filament/Pages/BatchRealization.php#L35-L110)
- [BatchRealizationDetail.php:28-77](file://app/Filament/Pages/BatchRealizationDetail.php#L28-L77)
- [BomBuilder.php:44-118](file://app/Filament/Pages/BomBuilder.php#L44-L118)
- [ProductionOutput.php:44-175](file://app/Filament/Pages/ProductionOutput.php#L44-L175)
- [ProductionOutputSummary.php:41-192](file://app/Filament/Pages/ProductionOutputSummary.php#L41-L192)
- [ProductionSettings.php:44-239](file://app/Filament/Pages/ProductionSettings.php#L44-L239)

## Architecture Overview
The pages follow a layered pattern with enhanced production workflow support:

- Page classes define UI state, actions, queries, and data transformations.
- Blade views render tables, sections, forms, and interactive trees.
- Models encapsulate domain entities such as production batches, item components, and production settings.
- Services compute derived data like raw material requirements from exploded BOMs and handle production output recording with automatic material consumption.

```mermaid
sequenceDiagram
participant User as "User"
participant PO as "ProductionOutput"
participant PS as "ProductionSettings"
participant POS as "ProductionOutputSummary"
participant View as "Blade Views"
participant Model as "ProductionBatch"
participant Setting as "ProductionSetting"
participant Service as "ProductionOutputService"
participant Movement as "InventoryMovement"
participant Balance as "InventoryBalance"
User->>PS : Configure production settings
PS->>Setting : Save global and division-specific settings
User->>PO : Record production output
PO->>Service : Validate and record output
Service->>Setting : Get effective settings for division
Service->>Movement : Create IN_PRODUCTION movement
Service->>Balance : Deduct material quantities
PO-->>View : Show success notification
User->>POS : View production summary
POS->>Movement : Query production outputs by division
POS-->>View : Render grouped statistics
```

**Diagram sources**
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionSettings.php:155-204](file://app/Filament/Pages/ProductionSettings.php#L155-L204)
- [ProductionOutputSummary.php:59-192](file://app/Filament/Pages/ProductionOutputSummary.php#L59-L192)
- [ProductionOutputService.php:129-198](file://app/Services/ProductionOutputService.php#L129-L198)

## Detailed Component Analysis

### Batch Realization Report
The report page shows a paginated table of production batches. Each row includes:

- Batch code and status badge.
- Planned output aggregated from batch items.
- Actual output aggregated from inventory movements marked as production input.
- Number of material types.
- Shortage badge counting materials with positive shortage.
- Start and finish dates.
- Actions to open the detail page or the standard batch view.

Key behaviors:

- The query uses eager aggregation for planned quantity, actual output, and material count.
- Status labels and colors come from production batch status options.
- Shortage is computed by filtering materials with positive shortage values.

```mermaid
flowchart TD
Start(["Open Batch Realization"]) --> Query["Query ProductionBatch<br/>with planned, actual, materials"]
Query --> Columns["Build columns:<br/>code, status, planned, actual,<br/>materials_count, shortage, dates"]
Columns --> Filters["Add status filter"]
Filters --> Actions["Add detail and view actions"]
Actions --> Render["Render Filament table"]
Render --> End(["User interacts with rows"])
```

**Diagram sources**
- [BatchRealization.php:40-110](file://app/Filament/Pages/BatchRealization.php#L40-L110)

**Section sources**
- [BatchRealization.php:19-110](file://app/Filament/Pages/BatchRealization.php#L19-L110)
- [batch-realization.blade.php:1-4](file://resources/views/filament/pages/batch-realization.blade.php#L1-L4)
- [ProductionBatch.php:27-57](file://app/Models/ProductionBatch.php#L27-L57)

### Batch Realization Detail
The detail page focuses on one production batch. It displays:

- A batch summary section with code, status, creator, material warehouse, output warehouse, date range, notes, and overall achievement percentage.
- An output realization table comparing planned vs realized quantities per finished item, including difference and percentage.
- A material realization table comparing required vs used quantities, remaining need, stock shortage, and usage status.
- Header actions for CSV export, printing, and returning to the report.

Data computation highlights:

- Output realization aggregates movement quantities by item and falls back to batch item actual quantity when no movement exists.
- Material realization aggregates used quantities from OUT_PRODUCTION movements, reads current inventory balance optionally filtered by the batch's material warehouse, and calculates remaining need and shortage.
- Percentage calculation guards against zero planned values.

CSV export writes:

- Batch header metadata.
- Output realization rows.
- Material realization rows.
- UTF-8 BOM for correct Indonesian character rendering in Excel.

```mermaid
classDiagram
class BatchRealizationDetail {
+mount(batch)
+outputRealisations() array
+materialRealisations() array
+percentage(planned, actual) float
+exportCsv() StreamedResponse
+getTitle() string
+getSubheading() string
+getHeaderActions() array
}
class ProductionBatch {
+items
+materials
+movements
+materialWarehouse
+outputWarehouse
+creator
+status_label
}
class InventoryMovement {
+type
+quantity
+item_id
}
class InventoryBalance {
+item_id
+warehouse_id
+quantity_on_hand
}
BatchRealizationDetail --> ProductionBatch : "loads"
BatchRealizationDetail --> InventoryMovement : "reads"
BatchRealizationDetail --> InventoryBalance : "reads"
```

**Diagram sources**
- [BatchRealizationDetail.php:18-214](file://app/Filament/Pages/BatchRealizationDetail.php#L18-L214)
- [ProductionBatch.php:59-116](file://app/Models/ProductionBatch.php#L59-L116)

```mermaid
sequenceDiagram
participant User as "User"
participant Detail as "BatchRealizationDetail"
participant View as "batch-realization-detail.blade.php"
participant Mov as "InventoryMovement"
participant Bal as "InventoryBalance"
User->>Detail : Open batch realization detail
Detail->>Detail : mount(batch)
Detail->>Mov : Group IN_PRODUCTION movements by item
Detail->>Bal : Read balances for material items
Detail-->>View : Provide outputRealisations() and materialRealisations()
View->>View : Compute totals, percentages, statuses
User->>Detail : Click "Unduh CSV"
Detail->>Detail : exportCsv()
Detail-->>User : Download CSV stream
```

**Diagram sources**
- [BatchRealizationDetail.php:30-77](file://app/Filament/Pages/BatchRealizationDetail.php#L30-L77)
- [BatchRealizationDetail.php:84-156](file://app/Filament/Pages/BatchRealizationDetail.php#L84-L156)
- [BatchRealizationDetail.php:158-213](file://app/Filament/Pages/BatchRealizationDetail.php#L158-L213)
- [batch-realization-detail.blade.php:5-262](file://resources/views/filament/pages/batch-realization-detail.blade.php#L5-L262)

**Section sources**
- [BatchRealizationDetail.php:18-214](file://app/Filament/Pages/BatchRealizationDetail.php#L18-L214)
- [batch-realization-detail.blade.php:1-264](file://resources/views/filament/pages/batch-realization-detail.blade.php#L1-L264)

### BOM Builder
The BOM Builder is the most complex page. It supports:

- Selecting a parent item through an infinite select form field.
- Loading existing composition groups from `ItemComponent`.
- Displaying a library of stockable items grouped by type.
- Reusing templates from other items that already have components.
- Drag-and-drop tree editing with before/after/in placement.
- Inline editing of quantity, note, active flag, and collapse state.
- Summary statistics: per-unit cost, total cost for production quantity, row count, leaf component count, and maximum level.
- Shopping list calculation aggregating leaf requirements and comparing with inventory balances.
- Validation preventing self-references, duplicate components, and cyclic relationships.
- Persistence wrapped in a database transaction, updating, creating, or deleting `ItemComponent` records.

#### Interactive Building Workflow
```mermaid
flowchart TD
SelectParent["Select parent item"] --> LoadGroups["Load composition groups"]
LoadGroups --> RenderTree["Render BOM tree"]
RenderTree --> AddFromLibrary["Drag or click to add component"]
AddFromLibrary --> Validate["Validate: not self, not duplicate, no cycle"]
Validate --> |Valid| UpdateGroups["Update groups and mark dirty"]
Validate --> |Invalid| Notify["Show invalid component notification"]
UpdateGroups --> Recalc["Recalculate summary and shopping list"]
Recalc --> Save["Save changes"]
Save --> Persist["Persist group via ItemComponent"]
Persist --> Success["Show saved notification"]
```

**Diagram sources**
- [BomBuilder.php:107-118](file://app/Filament/Pages/BomBuilder.php#L107-L118)
- [BomBuilder.php:455-503](file://app/Filament/Pages/BomBuilder.php#L455-L503)
- [BomBuilder.php:1321-1407](file://app/Filament/Pages/BomBuilder.php#L1321-L1407)
- [BomBuilder.php:1412-1455](file://app/Filament/Pages/BomBuilder.php#L1412-L1455)

#### Data Structures and Complexity
- Groups are stored as nested arrays keyed by parent item ID, each containing component rows with component item ID, quantity, note, active flag, and sort order.
- Tree rendering walks active rows recursively while limiting depth and avoiding cycles.
- Cost calculation memoizes unit costs per item to avoid recomputation across the hierarchy.
- Shopping list traversal accumulates leaf requirements and merges quantities by item ID.

Complexity considerations:

- Tree walk is proportional to the number of active component rows.
- Unit cost recursion is bounded by hierarchy depth and protected by ancestor stack checks.
- Shopping list recursion is bounded by path length and a hard limit to prevent excessive nesting.

```mermaid
classDiagram
class BomBuilder {
+mount()
+form(Schema) Schema
+table(Table) Table
+save() void
+discardChanges() void
+clearComposition() void
+addComponent(parentId, itemId, index) bool
+removeRow(parentId, index) void
+updateQuantity(parentId, index, value) void
+updateNote(parentId, index, value) void
+toggleActive(parentId, index) void
+moveRow(sourceParentId, index, targetParentId, targetIndex, position) void
+tree() array
+summary() array
+shoppingList() array
+libraryItems() array
+addOptions() array
+templateItems() array
+allRows() array
+persistGroup(parentId, rows) void
}
class ItemComponent {
+parent_item_id
+component_item_id
+quantity
+note
+is_active
+sort_order
+wouldCreateCycle(parentItemId, componentItemId) bool
}
BomBuilder --> ItemComponent : "persists and validates"
```

**Diagram sources**
- [BomBuilder.php:26-118](file://app/Filament/Pages/BomBuilder.php#L26-L118)
- [BomBuilder.php:455-612](file://app/Filament/Pages/BomBuilder.php#L455-L612)
- [BomBuilder.php:810-903](file://app/Filament/Pages/BomBuilder.php#L810-L903)
- [BomBuilder.php:910-991](file://app/Filament/Pages/BomBuilder.php#L910-L991)
- [BomBuilder.php:1070-1162](file://app/Filament/Pages/BomBuilder.php#L1070-L1162)
- [BomBuilder.php:1412-1455](file://app/Filament/Pages/BomBuilder.php#L1412-L1455)
- [ItemComponent.php:19-85](file://app/Models/ItemComponent.php#L19-L85)

#### Material Requirement Calculations
The BOM Builder calculates:

- Per-unit cost by summing active component quantities multiplied by their recursive unit cost.
- Total cost by multiplying per-unit cost by the production quantity.
- Shopping list by walking the active BOM tree, accumulating leaf requirements, and joining with inventory balances to show stock levels and estimated cost.

Material requirement logic in the BOM Builder differs from the production batch raw material calculation:

- BOM Builder focuses on building and validating item compositions and estimating costs and purchases.
- `BomExplosionService.rawMaterials` explodes planned batch items into raw materials and compares required quantities with inventory balances to compute shortages.

```mermaid
flowchart TD
Root["Root item selected"] --> ActiveRows["Collect active rows"]
ActiveRows --> Walk["Walk hierarchy recursively"]
Walk --> Leaf{"Has active children?"}
Leaf --> |No| Accumulate["Accumulate leaf requirement"]
Leaf --> |Yes| Expand["Expand child components"]
Expand --> Walk
Accumulate --> Aggregate["Aggregate by item ID"]
Aggregate --> Stock["Join with InventoryBalance"]
Stock --> Result["Shopping list with quantity, stock, subtotal"]
```

**Diagram sources**
- [BomBuilder.php:910-991](file://app/Filament/Pages/BomBuilder.php#L910-L991)
- [BomBuilder.php:1070-1162](file://app/Filament/Pages/BomBuilder.php#L1070-L1162)

**Section sources**
- [BomBuilder.php:26-118](file://app/Filament/Pages/BomBuilder.php#L26-L118)
- [BomBuilder.php:455-612](file://app/Filament/Pages/BomBuilder.php#L455-L612)
- [BomBuilder.php:810-991](file://app/Filament/Pages/BomBuilder.php#L810-L991)
- [BomBuilder.php:1070-1162](file://app/Filament/Pages/BomBuilder.php#L1070-L1162)
- [BomBuilder.php:1321-1455](file://app/Filament/Pages/BomBuilder.php#L1321-L1455)
- [bom-builder.blade.php:1-1348](file://resources/views/filament/pages/bom-builder.blade.php#L1-L1348)
- [BomExplosionService.php:22-107](file://app/Services/BomExplosionService.php#L22-L107)

### Production Output Recording
**Updated** Added new functionality for recording finished goods production with intelligent warehouse selection and automatic material consumption.

The Production Output page provides a streamlined interface for recording production completions. Key features include:

- **Division-aware processing**: Users select a division first, which automatically determines the appropriate material warehouse, output warehouse, and production batch based on production settings.
- **Smart item selection**: Only items with active components can be recorded as production output, ensuring proper material consumption tracking.
- **Real-time material preview**: Shows exactly which materials will be consumed and their current stock levels before saving.
- **Automatic validation**: Validates that all required production settings are configured before allowing output recording.
- **Integration with production settings**: Uses effective settings resolution that combines global defaults with division-specific overrides.

#### Division-Aware Warehouse Selection
```mermaid
flowchart TD
SelectDivision["Select Division"] --> GetEffective["Get Effective Settings"]
GetEffective --> CheckOverride{"Division Override Exists?"}
CheckOverride --> |Yes| UseOverride["Use Division-Specific Settings"]
CheckOverride --> |No| UseDefault["Use Global Default Settings"]
UseOverride --> ValidateSettings["Validate All Required Fields"]
UseDefault --> ValidateSettings
ValidateSettings --> Ready["Ready for Production Recording"]
```

**Diagram sources**
- [ProductionOutput.php:199-233](file://app/Filament/Pages/ProductionOutput.php#L199-L233)
- [ProductionOutputService.php:46-74](file://app/Services/ProductionOutputService.php#L46-L74)

#### Automatic Material Consumption Calculation
When recording production output, the system automatically:

- Validates that the selected item has active components
- Determines the effective production settings for the selected division
- Creates an IN_PRODUCTION inventory movement to the output warehouse
- Deducts required materials from the material warehouse
- Links the movement to the appropriate production batch
- Generates meaningful reference numbers and notes

```mermaid
sequenceDiagram
participant User as "User"
participant PO as "ProductionOutput"
participant Service as "ProductionOutputService"
participant Setting as "ProductionSetting"
participant Movement as "InventoryMovement"
participant Balance as "InventoryBalance"
User->>PO : Submit production output form
PO->>Service : Call record() method
Service->>Setting : Get effective settings for division
Setting-->>Service : Return material/output warehouses + batch
Service->>Movement : Create IN_PRODUCTION movement
Service->>Balance : Deduct material quantities
Movement-->>PO : Return created movement
PO-->>User : Show success notification
```

**Diagram sources**
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionOutputService.php:129-198](file://app/Services/ProductionOutputService.php#L129-L198)

**Section sources**
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [production-output.blade.php:1-12](file://resources/views/filament/pages/production-output.blade.php#L1-L12)
- [ProductionOutputService.php:15-207](file://app/Services/ProductionOutputService.php#L15-L207)

### Production Settings Configuration
**Updated** Added comprehensive production workflow configuration with global and division-specific settings management.

The Production Settings page enables administrators to configure production workflows through a dual-layer approach:

- **Global default settings**: Define baseline material warehouse, output warehouse, and production batch that apply to all divisions without specific overrides.
- **Division-specific overrides**: Configure different warehouses or batches for individual divisions, allowing flexible production routing across organizational units.
- **Repeater-based interface**: Efficiently manage multiple divisions using a table-style repeater component with inline editing capabilities.
- **Validation and feedback**: Provides clear indicators for missing configurations and ensures all required fields are properly set.

#### Dual-Layer Configuration System
```mermaid
flowchart TD
Global["Global Default Settings"] --> ApplyDefault["Apply to Divisions Without Overrides"]
DivisionSpecific["Division-Specific Overrides"] --> ApplyOverride["Override Global Settings"]
ApplyDefault --> Effective["Effective Settings Resolution"]
ApplyOverride --> Effective
Effective --> ProductionOutput["Used by Production Output Recording"]
```

**Diagram sources**
- [ProductionSettings.php:85-153](file://app/Filament/Pages/ProductionSettings.php#L85-L153)
- [ProductionSetting.php:20-51](file://app/Models/ProductionSetting.php#L20-L51)

#### Repeater Component Management
The settings page uses a sophisticated repeater component that:

- Displays all active divisions in a tabular format
- Allows inline editing of material warehouse, output warehouse, and production batch
- Supports partial overrides (only fill fields that differ from defaults)
- Automatically removes division-specific settings when all fields are cleared
- Maintains data integrity through database transactions

**Section sources**
- [ProductionSettings.php:23-239](file://app/Filament/Pages/ProductionSettings.php#L23-L239)
- [production-settings.blade.php:1-12](file://resources/views/filament/pages/production-settings.blade.php#L1-L12)
- [ProductionSetting.php:15-105](file://app/Models/ProductionSetting.php#L15-L105)

### Production Output Summary
**Updated** Added reporting functionality for viewing production output grouped by division.

The Production Output Summary page provides comprehensive reporting capabilities:

- **Division-based grouping**: Aggregates production output by the division associated with each produced item
- **Advanced filtering**: Supports filtering by division, production batch, and date ranges
- **Statistical summaries**: Displays total quantities and movement counts per division
- **Interactive table**: Features sortable columns, searchability, and pagination
- **Export-ready data**: Structured data suitable for further analysis or reporting

#### Division-Based Reporting
```mermaid
flowchart TD
Query["Query Production Movements"] --> Filter["Apply Filters<br/>(Division, Batch, Date)"]
Filter --> Group["Group by Division"]
Group --> Summarize["Calculate Totals"]
Summarize --> Display["Display Statistics & Table"]
```

**Diagram sources**
- [ProductionOutputSummary.php:59-192](file://app/Filament/Pages/ProductionOutputSummary.php#L59-L192)

**Section sources**
- [ProductionOutputSummary.php:23-192](file://app/Filament/Pages/ProductionOutputSummary.php#L23-L192)
- [production-output-summary.blade.php:1-29](file://resources/views/filament/pages/production-output-summary.blade.php#L1-L29)

## Dependency Analysis
The pages depend on shared domain concepts with enhanced production workflow support:

- Production batch status and relationships drive report and detail views.
- Inventory movements provide actual production output and material consumption.
- Inventory balances provide current stock levels for shortage and shopping list calculations.
- Item components store hierarchical BOM structures and include cycle detection helpers.
- Production settings enable flexible warehouse and batch assignment across divisions.
- Division model supports organizational structure for production routing.

```mermaid
graph LR
BR["BatchRealization"] --> PB["ProductionBatch"]
BRD["BatchRealizationDetail"] --> PB
BRD --> IM["InventoryMovement"]
BRD --> IB["InventoryBalance"]
BOM["BomBuilder"] --> IC["ItemComponent"]
BOM --> IB
BES["BomExplosionService"] --> IC
BES --> IB
PO["ProductionOutput"] --> POSVC["ProductionOutputService"]
PO --> PSM["ProductionSetting"]
PO --> DIV["Division"]
PO --> WH["Warehouse"]
POS["ProductionOutputSummary"] --> IM
POS --> DIV
PS["ProductionSettings"] --> PSM
PS --> WH
PS --> PB
POSVC --> SMS["StockMovementService"]
POSVC --> PSM
POSVC --> DIV
POSVC --> WH
```

**Diagram sources**
- [BatchRealization.php:40-110](file://app/Filament/Pages/BatchRealization.php#L40-L110)
- [BatchRealizationDetail.php:84-156](file://app/Filament/Pages/BatchRealizationDetail.php#L84-L156)
- [BomBuilder.php:910-991](file://app/Filament/Pages/BomBuilder.php#L910-L991)
- [BomExplosionService.php:22-107](file://app/Services/BomExplosionService.php#L22-L107)
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionOutputSummary.php:59-192](file://app/Filament/Pages/ProductionOutputSummary.php#L59-L192)
- [ProductionSettings.php:155-204](file://app/Filament/Pages/ProductionSettings.php#L155-L204)

**Section sources**
- [BatchRealization.php:40-110](file://app/Filament/Pages/BatchRealization.php#L40-L110)
- [BatchRealizationDetail.php:84-156](file://app/Filament/Pages/BatchRealizationDetail.php#L84-L156)
- [BomBuilder.php:910-991](file://app/Filament/Pages/BomBuilder.php#L910-L991)
- [BomExplosionService.php:22-107](file://app/Services/BomExplosionService.php#L22-L107)
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionOutputSummary.php:59-192](file://app/Filament/Pages/ProductionOutputSummary.php#L59-L192)
- [ProductionSettings.php:155-204](file://app/Filament/Pages/ProductionSettings.php#L155-L204)

## Performance Considerations
- Use eager loading for batch relationships to reduce N+1 queries in report and detail pages.
- Cache computed results within the BOM Builder session state using private caches for all rows, item map, summary, and shopping list.
- Limit recursion depth and path length during BOM traversal to prevent excessive memory use.
- Prefer grouped queries for aggregating movement quantities and inventory balances.
- Stream CSV exports instead of building large in-memory strings.
- Use efficient division-based summarization queries that leverage database-level aggregation.
- Implement lazy loading for production settings to minimize initial page load time.
- Utilize database transactions for batch operations in production settings updates.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:

- **No production output recorded**: Check whether inventory movements exist with the production input type for the batch. The detail page falls back to batch item actual quantity only when no movement is present.
- **Material shortage shown**: Compare required material quantities from the BOM with current inventory balances at the material warehouse. Resolve shortages by procuring materials or adjusting planned quantities.
- **Cannot add component**: Ensure the component is not the same as the parent, is not already present in the assembly, and does not create a cycle. The page shows a danger notification and marks the groups field invalid.
- **Duplicate component in assembly**: The save validation rejects assemblies with repeated component IDs under the same parent.
- **Cyclic composition detected**: Both the BOM Builder and `ItemComponent.wouldCreateCycle` detect cycles; remove or reorder components to break the loop.
- **Unsaved changes warning**: Changing the parent item without saving triggers a warning about discarded previous changes.
- **Production output cannot be recorded**: Verify that production settings are configured for the selected division. Check that material warehouse, output warehouse, and production batch are all set either globally or for the specific division.
- **Division-specific settings not applying**: Ensure the division override is properly saved and that the effective settings resolution is working correctly. Clear any conflicting global settings.
- **Material preview shows incorrect quantities**: Verify that the item has active components and that the production settings are correctly configured for the selected division.

**Section sources**
- [BatchRealizationDetail.php:84-156](file://app/Filament/Pages/BatchRealizationDetail.php#L84-L156)
- [BomBuilder.php:455-503](file://app/Filament/Pages/BomBuilder.php#L455-L503)
- [BomBuilder.php:1321-1407](file://app/Filament/Pages/BomBuilder.php#L1321-L1407)
- [ItemComponent.php:50-84](file://app/Models/ItemComponent.php#L50-L84)
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionSettings.php:155-204](file://app/Filament/Pages/ProductionSettings.php#L155-L204)

## Conclusion
The specialized production pages provide a comprehensive workflow ecosystem:

- Build and validate hierarchical BOMs interactively.
- Plan production batches with expected outputs and material needs.
- Configure flexible production workflows with global defaults and division-specific overrides.
- Record finished goods production with automatic material consumption and division-aware processing.
- Track actual output and material usage through inventory movements.
- Review completion reports with clear metrics and export capabilities.
- Integrate inventory balances to estimate purchasing needs and identify shortages.

Together, these pages connect user interactions with domain data to support accurate production planning, execution, configuration, and reporting across complex multi-division manufacturing environments. The addition of production output recording and settings management completes the production workflow, enabling end-to-end traceability from BOM creation through production completion.