# Stock Reconciliation and Opname

<cite>
**Referenced Files in This Document**
- [StockOpname.php](file://app/Models/StockOpname.php)
- [StockOpnameLine.php](file://app/Models/StockOpnameLine.php)
- [StockOpnameService.php](file://app/Services/StockOpnameService.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [stock-card.blade.php](file://resources/views/filament/pages/stock-card.blade.php)
- [StockCard.php](file://app/Filament/Pages/StockCard.php)
- [2026_11_19_000002_create_stock_opnames_table.php](file://database/migrations/2026_11_19_000002_create_stock_opnames_table.php)
- [2026_11_19_000003_create_stock_opname_lines_table.php](file://database/migrations/2026_11_19_000003_create_stock_opname_lines_table.php)
- [2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php](file://database/migrations/2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php)
- [2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php](file://database/migrations/2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php)
- [StockOpnameResource.php](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php)
- [CreateStockOpname.php](file://app/Filament/Resources/StockOpnames/Pages/CreateStockOpname.php)
- [ListStockOpnames.php](file://app/Filament/Resources/StockOpnames/Pages/ListStockOpnames.php)
- [ViewStockOpname.php](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php)
- [LinesRelationManager.php](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php)
- [MovementsRelationManager.php](file://app/Filament/Resources/StockOpnames/RelationManagers/MovementsRelationManager.php)
- [StockOpnameTest.php](file://tests/Feature/StockOpnameTest.php)
</cite>

## Update Summary
**Changes Made**
- Added production batch integration with foreign key relationships
- Updated StockOpname model with production batch relationship
- Enhanced StockOpnameService with batch validation and assignment methods
- Added Filament admin interface enhancements for batch selection and management
- Updated database schema with production_batch_id column
- Enhanced Stock Card page with batch filtering capabilities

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
This document explains the stock reconciliation and opname processes implemented in the application. It focuses on:
- Managing stock counting sessions with the StockOpname model.
- Recording individual item counts with the StockOpnameLine model.
- The end-to-end workflow provided by StockOpnameService for creating opname sessions, recording physical counts, calculating variances, and generating adjustment entries.
- **New**: Production batch integration allowing opnames to be associated with specific production batches for better tracking and reporting.
- Real-time stock visualization through the Stock Card page.
- Practical examples of conducting stock opname procedures, handling discrepancies, and reconciling physical versus system quantities.
- Approval workflow and audit requirements for stock adjustments.

## Project Structure
The stock opname feature spans models, services, Filament resources and pages, migrations, and tests. The key areas are:
- Models define entities and relationships for opname sessions, lines, and production batch associations.
- Service encapsulates business logic for creation, posting, cancellation, and batch management.
- Filament UI provides listing, creation, viewing, line management, import/export, movement review, and batch assignment.
- Migrations define database schema for opnames, lines, movements, and production batch relationships.
- Tests validate core workflows, batch integration, and edge cases.

```mermaid
graph TB
subgraph "Domain"
SO["StockOpname"]
SOL["StockOpnameLine"]
IM["InventoryMovement"]
IB["InventoryBalance"]
PB["ProductionBatch"]
end
subgraph "UI"
SR["StockOpnameResource"]
CR["CreateStockOpname"]
VR["ViewStockOpname"]
LM["LinesRelationManager"]
MM["MovementsRelationManager"]
SC["StockCard Page"]
end
subgraph "Logic"
SOS["StockOpnameService"]
end
subgraph "Schema"
M1["stock_opnames table"]
M2["stock_opname_lines table"]
M3["inventory_movements.stock_opname_id"]
M4["production_batches relationship"]
end
SR --> SOS
CR --> SOS
VR --> SOS
LM --> SO
MM --> IM
SC --> IM
SO --> SOL
SO --> IM
SO --> PB
SOL --> SO
SOS --> SO
SOS --> SOL
SOS --> IM
SOS --> IB
SOS --> PB
M1 --> SO
M2 --> SOL
M3 --> IM
M4 --> PB
```

**Diagram sources**
- [StockOpname.php:21-113](file://app/Models/StockOpname.php#L21-L113)
- [StockOpnameLine.php:21-93](file://app/Models/StockOpnameLine.php#L21-L93)
- [StockOpnameService.php:14-199](file://app/Services/StockOpnameService.php#L14-L199)
- [ProductionBatch.php:61-170](file://app/Models/ProductionBatch.php#L61-L170)
- [StockOpnameResource.php:27-223](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L27-L223)
- [CreateStockOpname.php:12-36](file://app/Filament/Resources/StockOpnames/Pages/CreateStockOpname.php#L12-L36)
- [ViewStockOpname.php:18-184](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L18-L184)
- [LinesRelationManager.php:27-228](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php#L27-L228)
- [MovementsRelationManager.php:10-53](file://app/Filament/Resources/StockOpnames/RelationManagers/MovementsRelationManager.php#L10-L53)
- [StockCard.php:17-149](file://app/Filament/Pages/StockCard.php#L17-L149)
- [2026_11_19_000002_create_stock_opnames_table.php:14-34](file://database/migrations/2026_11_19_000002_create_stock_opnames_table.php#L14-L34)
- [2026_11_19_000003_create_stock_opname_lines_table.php:14-35](file://database/migrations/2026_11_19_000003_create_stock_opname_lines_table.php#L14-L35)
- [2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php:14-20](file://database/migrations/2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php#L14-L20)
- [2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php:14-32](file://database/migrations/2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php#L14-L32)

**Section sources**
- [StockOpname.php:21-113](file://app/Models/StockOpname.php#L21-L113)
- [StockOpnameLine.php:21-93](file://app/Models/StockOpnameLine.php#L21-L93)
- [StockOpnameService.php:14-199](file://app/Services/StockOpnameService.php#L14-L199)
- [ProductionBatch.php:61-170](file://app/Models/ProductionBatch.php#L61-L170)
- [StockOpnameResource.php:27-223](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L27-L223)
- [CreateStockOpname.php:12-36](file://app/Filament/Resources/StockOpnames/Pages/CreateStockOpname.php#L12-L36)
- [ViewStockOpname.php:18-184](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L18-L184)
- [LinesRelationManager.php:27-228](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php#L27-L228)
- [MovementsRelationManager.php:10-54](file://app/Filament/Resources/StockOpnames/RelationManagers/MovementsRelationManager.php#L10-L54)
- [StockCard.php:17-149](file://app/Filament/Pages/StockCard.php#L17-L149)
- [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)
- [2026_11_19_000002_create_stock_opnames_table.php:14-34](file://database/migrations/2026_11_19_000002_create_stock_opnames_table.php#L14-L34)
- [2026_11_19_000003_create_stock_opname_lines_table.php:14-35](file://database/migrations/2026_11_19_000003_create_stock_opname_lines_table.php#L14-L35)
- [2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php:14-20](file://database/migrations/2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php#L14-L20)
- [2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php:14-32](file://database/migrations/2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php#L14-L32)

## Core Components
- StockOpname represents a stock counting session per warehouse. It tracks status (draft, completed, cancelled), creator/completer, timestamps, aggregates like counted and difference lines, and **newly added** production batch association for better tracking.
- StockOpnameLine represents an individual item's snapshot and count within an opname. It stores system quantity at snapshot time, physical count, computed difference, and posted adjustment quantity. It also records who counted and when.
- StockOpnameService orchestrates:
  - Creating an opname and snapshotting all stockable items into lines.
  - **Updated**: Validating and assigning production batches during creation.
  - Posting the opname: validating draft state, requiring at least one counted line, computing deltas against current balances, creating adjustment inventory movements with batch association, updating adjustment_quantity, and marking the opname completed.
  - **New**: Updating production batch assignments for draft opnames only.
  - Cancelling draft opnames.

Key responsibilities:
- Data integrity: transactions, row locking, validation exceptions.
- Auditability: created_by, completed_by, counted_by, timestamps.
- Traceability: reference code linking movements back to opname, **and production batch association**.
- **New**: Batch validation preventing cancelled batches from being selected.

**Section sources**
- [StockOpname.php:21-113](file://app/Models/StockOpname.php#L21-L113)
- [StockOpnameLine.php:21-93](file://app/Models/StockOpnameLine.php#L21-L93)
- [StockOpnameService.php:14-199](file://app/Services/StockOpnameService.php#L14-L199)

## Architecture Overview
The opname process flows from user actions in Filament pages through service methods to database updates and movement creation, with enhanced production batch integration.

```mermaid
sequenceDiagram
participant User as "User"
participant CreatePage as "CreateStockOpname"
participant ViewPage as "ViewStockOpname"
participant LinesMgr as "LinesRelationManager"
participant Service as "StockOpnameService"
participant DB as "Database"
participant MovSvc as "StockMovementService"
participant Batch as "ProductionBatch"
User->>CreatePage : Select warehouse and optional batch
CreatePage->>Service : create(warehouse, attributes)
Service->>Batch : Validate selectable batch
Batch-->>Service : Return validated batch ID
Service->>DB : Insert stock_opnames with batch_id
Service->>DB : Snapshot stockable items into stock_opname_lines
Service-->>CreatePage : Return opname
User->>ViewPage : Set or change batch (if draft)
ViewPage->>Service : updateBatch(opname, batch_id)
Service->>DB : Lock opname row
Service->>DB : Validate draft status and batch selection
Service->>DB : Update production_batch_id
User->>LinesMgr : Enter physical counts or import CSV
LinesMgr->>DB : Update counted_quantity, counters, timestamps
User->>ViewPage : Click Post opname
ViewPage->>Service : post(opname)
Service->>DB : Lock opname row
Service->>DB : Validate draft and at least one counted line
loop For each counted line
Service->>DB : Read current InventoryBalance
Service->>MovSvc : record adjustment movement with batch_id if delta != 0
MovSvc->>DB : Insert InventoryMovement with production_batch_id
Service->>DB : Update adjustment_quantity and last_counted_at
end
Service->>DB : Mark opname completed
Service-->>ViewPage : Success
```

**Diagram sources**
- [CreateStockOpname.php:18-36](file://app/Filament/Resources/StockOpnames/Pages/CreateStockOpname.php#L18-L36)
- [StockOpnameService.php:21-66](file://app/Services/StockOpnameService.php#L21-L66)
- [StockOpnameService.php:71-139](file://app/Services/StockOpnameService.php#L71-L139)
- [StockOpnameService.php:144-162](file://app/Services/StockOpnameService.php#L144-L162)
- [ViewStockOpname.php:76-114](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L76-L114)
- [ProductionBatch.php:94-115](file://app/Models/ProductionBatch.php#L94-L115)
- [LinesRelationManager.php:48-86](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php#L48-L86)

## Detailed Component Analysis

### StockOpname Model
Responsibilities:
- Status constants and helpers for draft, completed, cancelled.
- Relationships to Warehouse, production batch, lines, movements, creator, completer.
- Aggregators for progress and discrepancy counts.
- **Updated**: Now includes production batch relationship for tracking which production batch the opname is associated with.

```mermaid
classDiagram
class StockOpname {
+string code
+int warehouse_id
+int? production_batch_id
+string status
+text note
+int created_by
+datetime completed_at
+int completed_by
+isDraft() bool
+isCompleted() bool
+countedLinesCount() int
+differenceLinesCount() int
}
class Warehouse
class ProductionBatch
class StockOpnameLine
class InventoryMovement
class User
StockOpname --> Warehouse : "belongsTo"
StockOpname --> ProductionBatch : "belongsTo"
StockOpname --> StockOpnameLine : "hasMany"
StockOpname --> InventoryMovement : "hasMany"
StockOpname --> User : "creator"
StockOpname --> User : "completer"
```

**Diagram sources**
- [StockOpname.php:21-113](file://app/Models/StockOpname.php#L21-L113)

**Section sources**
- [StockOpname.php:21-113](file://app/Models/StockOpname.php#L21-L113)

### StockOpnameLine Model
Responsibilities:
- Stores system_quantity at snapshot time, counted_quantity, and posted adjustment_quantity.
- Auto-captures counted_at and counted_by when counted_quantity changes.
- Computes difference_quantity and formats display values.

```mermaid
classDiagram
class StockOpnameLine {
+int stock_opname_id
+uuid item_id
+decimal system_quantity
+decimal counted_quantity
+decimal adjustment_quantity
+datetime counted_at
+int counted_by
+text note
+getDifferenceQuantityAttribute() float?
+formatQuantity(quantity) string?
}
class StockOpname
class Item
class User
StockOpnameLine --> StockOpname : "belongsTo"
StockOpnameLine --> Item : "belongsTo"
StockOpnameLine --> User : "counter"
```

**Diagram sources**
- [StockOpnameLine.php:21-93](file://app/Models/StockOpnameLine.php#L21-L93)

**Section sources**
- [StockOpnameLine.php:21-93](file://app/Models/StockOpnameLine.php#L21-L93)

### StockOpnameService Workflow
Key operations:
- create: Generates unique code, validates production batch selection, creates opname, snapshots all stockable items into lines with system_quantity from InventoryBalance.
- **Updated**: post: Validates draft state, ensures at least one counted line, computes delta vs current balance, creates adjustment movements with production batch association for non-zero deltas, updates adjustment_quantity and last_counted_at, marks opname completed.
- **New**: updateBatch: Only allows updating production batch for draft opnames, validates batch selection using ProductionBatch::validateSelectable.
- cancel: Only allows cancelling draft opnames.

```mermaid
flowchart TD
Start([Function Entry]) --> ValidateState["Validate opname is draft"]
ValidateState --> CheckLines{"At least one counted line?"}
CheckLines --> |No| ThrowError["Throw validation error"]
CheckLines --> |Yes| IterateLines["Iterate counted lines"]
IterateLines --> ReadBalance["Read current InventoryBalance"]
ReadBalance --> ComputeDelta["Compute delta = counted - current"]
ComputeDelta --> DeltaNonZero{"abs(delta) >= threshold?"}
DeltaNonZero --> |Yes| RecordMovement["Record adjustment movement via StockMovementService with production_batch_id"]
DeltaNonZero --> |No| SkipMovement["Skip movement"]
RecordMovement --> UpdateLine["Update adjustment_quantity"]
SkipMovement --> UpdateLine
UpdateLine --> UpdateBalance["Update last_counted_at"]
UpdateBalance --> NextLine{"More lines?"}
NextLine --> |Yes| ReadBalance
NextLine --> |No| CompleteOpname["Mark opname completed with timestamps and user"]
CompleteOpname --> End([Function Exit])
ThrowError --> End
```

**Diagram sources**
- [StockOpnameService.php:71-139](file://app/Services/StockOpnameService.php#L71-L139)

**Section sources**
- [StockOpnameService.php:21-66](file://app/Services/StockOpnameService.php#L21-L66)
- [StockOpnameService.php:71-139](file://app/Services/StockOpnameService.php#L71-L139)
- [StockOpnameService.php:144-162](file://app/Services/StockOpnameService.php#L144-L162)
- [StockOpnameService.php:167-183](file://app/Services/StockOpnameService.php#L167-L183)

### Filament UI for Stock Opname
- StockOpnameResource: Lists opnames with progress and discrepancy badges; filters by status, warehouse, and date range; **updated** to show production batch information; exposes view and delete actions.
- CreateStockOpname: Delegates to StockOpnameService.create with production batch support and redirects to view page.
- ViewStockOpname: Displays opname details including production batch, shows progress and differences, and provides header actions to set batch, post, or cancel.
- LinesRelationManager: In-table editing of counted_quantity, bulk actions to fill from system, clear counts, add items, import/export CSV.
- MovementsRelationManager: Shows adjustment movements generated by posting, now including production batch information.

```mermaid
graph LR
SR["StockOpnameResource"] --> |list| LSN["ListStockOpnames"]
SR --> |create| CRP["CreateStockOpname"]
SR --> |view| VSP["ViewStockOpname"]
VSP --> |set batch| SB["Set Batch Action"]
VSP --> |lines| LRM["LinesRelationManager"]
VSP --> |movements| MRN["MovementsRelationManager"]
SB --> SOS["StockOpnameService.updateBatch"]
```

**Diagram sources**
- [StockOpnameResource.php:27-223](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L27-L223)
- [CreateStockOpname.php:12-36](file://app/Filament/Resources/StockOpnames/Pages/CreateStockOpname.php#L12-L36)
- [ViewStockOpname.php:18-184](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L18-L184)
- [LinesRelationManager.php:27-228](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php#L27-L228)
- [MovementsRelationManager.php:10-54](file://app/Filament/Resources/StockOpnames/RelationManagers/MovementsRelationManager.php#L10-L54)

**Section sources**
- [StockOpnameResource.php:27-223](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L27-L223)
- [CreateStockOpname.php:12-36](file://app/Filament/Resources/StockOpnames/Pages/CreateStockOpname.php#L12-L36)
- [ListStockOpnames.php:9-19](file://app/Filament/Resources/StockOpnames/Pages/ListStockOpnames.php#L9-L19)
- [ViewStockOpname.php:18-184](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L18-L184)
- [LinesRelationManager.php:27-228](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php#L27-L228)
- [MovementsRelationManager.php:10-54](file://app/Filament/Resources/StockOpnames/RelationManagers/MovementsRelationManager.php#L10-L54)

### Stock Card for Real-Time Visualization
The Stock Card page displays real-time stock history with running balances per item and warehouse. It uses window functions to compute running balance across movements and supports filtering by item, warehouse, division, and **updated** production batch.

```mermaid
flowchart TD
A["User opens Stock Card"] --> B["Query InventoryMovement"]
B --> C["Select running_balance using window function"]
C --> D["Render table with columns: time, item, warehouse, type, qty_in/out, running_balance, batch, reference, note"]
D --> E["Filter by item, warehouse, batch, division"]
E --> F["Sort by occurred_at desc"]
```

**Diagram sources**
- [StockCard.php:17-149](file://app/Filament/Pages/StockCard.php#L17-L149)
- [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)

**Section sources**
- [StockCard.php:17-149](file://app/Filament/Pages/StockCard.php#L17-L149)
- [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)

### Database Schema Highlights
- stock_opnames: Unique code, warehouse association, **updated** production batch association, status, notes, creator/completer, timestamps, indexes for warehouse and status.
- stock_opname_lines: Links to opname and item, system/counted/adjustment quantities, counter info, notes, unique constraint per opname+item.
- inventory_movements: Receives stock_opname_id to link adjustment movements back to the originating opname, **updated** to include production_batch_id for batch tracking.

```mermaid
erDiagram
STOCK_OPNAMES {
bigint id PK
string code UK
bigint warehouse_id FK
bigint production_batch_id FK
string status
text note
bigint created_by FK
datetime completed_at
bigint completed_by FK
timestamp created_at
timestamp updated_at
}
STOCK_OPNAME_LINES {
bigint id PK
bigint stock_opname_id FK
uuid item_id FK
decimal system_quantity
decimal counted_quantity
decimal adjustment_quantity
datetime counted_at
bigint counted_by FK
text note
timestamp created_at
timestamp updated_at
}
INVENTORY_MOVEMENTS {
bigint id PK
uuid item_id FK
bigint warehouse_id FK
string type
decimal quantity
bigint stock_opname_id FK
bigint production_batch_id FK
string reference
text note
bigint created_by FK
timestamp occurred_at
timestamp created_at
timestamp updated_at
}
PRODUCTION_BATCHES {
bigint id PK
string batch_code
string status
timestamp created_at
timestamp updated_at
}
STOCK_OPNAMES ||--o{ STOCK_OPNAME_LINES : "has many"
STOCK_OPNAMES ||--o{ INVENTORY_MOVEMENTS : "has many"
STOCK_OPNAMES }o--|| PRODUCTION_BATCHES : "belongs to"
```

**Diagram sources**
- [2026_11_19_000002_create_stock_opnames_table.php:14-34](file://database/migrations/2026_11_19_000002_create_stock_opnames_table.php#L14-L34)
- [2026_11_19_000003_create_stock_opname_lines_table.php:14-35](file://database/migrations/2026_11_19_000003_create_stock_opname_lines_table.php#L14-L35)
- [2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php:14-20](file://database/migrations/2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php#L14-L20)
- [2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php:14-32](file://database/migrations/2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php#L14-L32)

**Section sources**
- [2026_11_19_000002_create_stock_opnames_table.php:14-34](file://database/migrations/2026_11_19_000002_create_stock_opnames_table.php#L14-L34)
- [2026_11_19_000003_create_stock_opname_lines_table.php:14-35](file://database/migrations/2026_11_19_000003_create_stock_opname_lines_table.php#L14-L35)
- [2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php:14-20](file://database/migrations/2026_11_19_000004_add_stock_opname_id_to_inventory_movements_table.php#L14-L20)
- [2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php:14-32](file://database/migrations/2026_11_30_000001_add_production_batch_id_to_stock_opnames_table.php#L14-L32)

## Dependency Analysis
- StockOpname depends on Warehouse, User, StockOpnameLine, InventoryMovement, **and ProductionBatch**.
- StockOpnameLine depends on StockOpname, Item, User.
- StockOpnameService depends on InventoryBalance, InventoryMovement, Item, StockOpname, StockOpnameLine, Warehouse, ProductionBatch, and StockMovementService.
- Filament components depend on models and services to render data and perform actions.

```mermaid
graph TB
SO["StockOpname"] --> W["Warehouse"]
SO --> U["User"]
SO --> SOL["StockOpnameLine"]
SO --> IM["InventoryMovement"]
SO --> PB["ProductionBatch"]
SOL --> SO
SOL --> I["Item"]
SOL --> U
SOS["StockOpnameService"] --> SO
SOS --> SOL
SOS --> IM
SOS --> IB["InventoryBalance"]
SOS --> I
SOS --> W
SOS --> PB
SOS --> SMS["StockMovementService"]
```

**Diagram sources**
- [StockOpname.php:54-83](file://app/Models/StockOpname.php#L54-L83)
- [StockOpnameLine.php:59-72](file://app/Models/StockOpnameLine.php#L59-L72)
- [StockOpnameService.php:5-13](file://app/Services/StockOpnameService.php#L5-L13)

**Section sources**
- [StockOpname.php:54-83](file://app/Models/StockOpname.php#L54-L83)
- [StockOpnameLine.php:59-72](file://app/Models/StockOpnameLine.php#L59-L72)
- [StockOpnameService.php:5-13](file://app/Services/StockOpnameService.php#L5-L13)

## Performance Considerations
- Batch insertion of opname lines during creation reduces round-trips for large catalogs.
- Row-level locking (lockForUpdate) prevents race conditions during posting.
- Window function for running balance in Stock Card avoids multiple queries for cumulative totals.
- Indexes on warehouse_id and status improve list performance.
- **Updated**: Production batch validation occurs once during creation/update, minimizing database overhead.

## Troubleshooting Guide
Common issues and resolutions:
- Posting fails because no lines were counted: Ensure at least one line has counted_quantity set before posting.
- Posting fails because opname is not draft: Only draft opnames can be posted or cancelled. Completed opnames are locked.
- Adjustment not created: If counted_quantity equals current balance (within rounding threshold), no movement is recorded; check delta calculation.
- Import errors:
  - Unknown item code: Verify item exists and is stockable.
  - Item outside opname scope: Only items present in the opname snapshot can be imported.
  - Completed opname: Import is disabled for non-draft opnames.
- Export includes all lines regardless of table filter: Use export action to get full dataset; use table filters for visual inspection only.
- **New**: Batch-related errors:
  - Cannot select cancelled batch: Only active batches can be assigned to opnames.
  - Cannot change batch after posting: Batch assignment is only allowed for draft opnames.
  - Invalid batch ID: Ensure the selected batch exists and is valid.

Validation and behavior are covered by tests that assert:
- Creation snapshots correct system quantities.
- Posting adjusts balances and creates movements.
- Uncounted lines are skipped.
- Completed opnames cannot be reposted or cancelled.
- Draft opnames can be cancelled.
- Counting lines captures counter and timestamp.
- Fill system and clear counts work as expected.
- Import/export behaviors match expectations.
- **New**: Production batch integration works correctly, including validation and assignment restrictions.

**Section sources**
- [StockOpnameService.php:71-139](file://app/Services/StockOpnameService.php#L71-L139)
- [StockOpnameService.php:144-162](file://app/Services/StockOpnameService.php#L144-L162)
- [StockOpnameService.php:167-183](file://app/Services/StockOpnameService.php#L167-L183)
- [StockOpnameTest.php:92-122](file://tests/Feature/StockOpnameTest.php#L92-L122)
- [StockOpnameTest.php:124-180](file://tests/Feature/StockOpnameTest.php#L124-L180)
- [StockOpnameTest.php:182-215](file://tests/Feature/StockOpnameTest.php#L182-L215)
- [StockOpnameTest.php:217-283](file://tests/Feature/StockOpnameTest.php#L217-L283)
- [StockOpnameTest.php:285-299](file://tests/Feature/StockOpnameTest.php#L285-L299)
- [StockOpnameTest.php:301-325](file://tests/Feature/StockOpnameTest.php#L301-L325)
- [StockOpnameTest.php:327-360](file://tests/Feature/StockOpnameTest.php#L327-L360)
- [StockOpnameTest.php:362-524](file://tests/Feature/StockOpnameTest.php#L362-L524)
- [StockOpnameTest.php:526-596](file://tests/Feature/StockOpnameTest.php#L526-L596)

## Conclusion
The stock reconciliation and opname implementation provides a robust, auditable process for aligning physical stock with system records, now enhanced with production batch integration. Key strengths include:
- Clear lifecycle management for opname sessions with draft, completed, and cancelled states.
- Accurate variance computation and automatic generation of adjustment movements.
- Strong audit trails capturing creators, completers, and counters with timestamps.
- Flexible UI for manual entry, bulk operations, and CSV import/export.
- Real-time stock visibility through the Stock Card page.
- **New**: Production batch integration enabling better tracking and reporting of stock adjustments by production batch.

Approval workflow and audit requirements:
- The current implementation does not include a separate approval step; posting transitions directly from draft to completed.
- Auditability is achieved through user attribution (created_by, completed_by, counted_by) and linkage of adjustment movements to opname codes and production batches.
- To introduce formal approvals, consider adding an intermediate approved state and restricting posting until approved, while preserving existing audit fields and movement references.

**Updated**: The production batch integration enhances traceability by associating stock adjustments with specific production batches, enabling better cost accounting and production tracking. Batch validation ensures only active batches can be selected, and batch assignment is restricted to draft opnames to maintain data integrity.

[No sources needed since this section summarizes without analyzing specific files]