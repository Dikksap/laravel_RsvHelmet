# Inventory Movement Processing

<cite>
**Referenced Files in This Document**   
- [InventoryMovement.php](file://app/Models/InventoryMovement.php)
- [StockMovementService.php](file://app/Services/StockMovementService.php)
- [InventoryMovementResource.php](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php)
- [CreateInventoryMovement.php](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php)
- [ListInventoryMovements.php](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php)
- [StockTransactionReportPdfController.php](file://app/Http/Controllers/StockTransactionReportPdfController.php)
- [StockTransactionReportExcelController.php](file://app/Http/Controllers/StockTransactionReportExcelController.php)
- [StockTransactionReportService.php](file://app/Services/StockTransactionReportService.php)
- [AdminPanelProvider.php](file://app/Providers/Filament/AdminPanelProvider.php)
- [Delivery.php](file://app/Models/Delivery.php)
- [DeliveryService.php](file://app/Services/DeliveryService.php)
- [2026_11_27_000003_add_delivery_id_to_inventory_movements_table.php](file://database/migrations/2026_11_27_000003_add_delivery_id_to_inventory_movements_table.php)
- [Vendor.php](file://app/Models/Vendor.php)
- [InventoryBalanceResource.php](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php)
- [StockCard.php](file://app/Filament/Pages/StockCard.php)
- [MovementsRelationManager.php](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php)
- [StockMovementTest.php](file://tests/Feature/StockMovementTest.php)
- [MassStockTransferTest.php](file://tests/Feature/MassStockTransferTest.php)
- [DeliveryTest.php](file://tests/Feature/DeliveryTest.php)
- [2026_11_26_000003_add_vendor_id_to_inventory_movements_table.php](file://database/migrations/2026_11_26_000003_add_vendor_id_to_inventory_movements_table.php)
- [EditProductionBatch.php](file://app/Filament/Resources/ProductionBatches/Pages/EditProductionBatch.php)
- [ListProductionBatches.php](file://app/Filament/Resources/ProductionBatches/Pages/ListProductionBatches.php)
- [BatchRequirementService.php](file://app/Services/BatchRequirementService.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [EditInventoryMovement.php](file://app/Filament/Resources/InventoryMovements/Pages/EditInventoryMovement.php)
- [InventoryMovementBatchEditTest.php](file://tests/Feature/InventoryMovementBatchEditTest.php)
- [StockTransactionReportTest.php](file://tests/Feature/StockTransactionReportTest.php)
</cite>

## Update Summary
**Changes Made**   
- **Added report generation functionality with filter preservation for 'Cetak laporan' (Print Report) and 'Ekspor Excel' (Export Excel) actions**
- **Enhanced ListInventoryMovements page with getReportUrl() and getExportUrl() methods that preserve active table filters, search terms, and date ranges**
- **Implemented StockTransactionReportService for building filtered reports from current table state**
- **Added PDF and Excel controllers that accept query parameters for filter preservation**
- **Updated routes configuration for stock transaction report endpoints**
- **Added comprehensive testing for filter preservation across all report types**

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Core Components](#core-components)
4. [Architecture Overview](#architecture-overview)
5. [Detailed Component Analysis](#detailed-component-analysis)
6. [Multi-Item Transaction System](#multi-item-transaction-system)
7. [Repeater-Based Bulk Entry Interface](#repeater-based-bulk-entry-interface)
8. [Report Generation and Filter Preservation](#report-generation-and-filter-preservation)
9. [Delivery Traceability Integration](#delivery-traceability-integration)
10. [Vendor Tracking Integration](#vendor-tracking-integration)
11. [Production Batch Integration](#production-batch-integration)
12. [Batch Editing Functionality](#batch-editing-functionality)
13. [Bulk Transfer Operations](#bulk-transfer-operations)
14. [Enhanced Filtering Capabilities](#enhanced-filtering-capabilities)
15. [Dependency Analysis](#dependency-analysis)
16. [Performance Considerations](#performance-considerations)
17. [Troubleshooting Guide](#troubleshooting-guide)
18. [Conclusion](#conclusion)

## Introduction
This document explains how inventory movement processing works in the system. It focuses on the `InventoryMovement` model, which records every stock transaction, and the `StockMovementService`, which validates, creates, and processes movements such as purchases, production output, material consumption, warehouse transfers, adjustments, deletions, and delivery-related transactions. The system now features enhanced multi-item transaction capabilities with repeater-based UI for bulk item entry, sophisticated production batch integration with automatic material consumption, comprehensive bulk transfer operations, improved filtering capabilities, vendor tracking for purchase transactions, delivery traceability for complete supply chain visibility, comprehensive batch editing functionality for efficient production batch management, and advanced report generation with filter preservation for both PDF and Excel exports.

## Project Structure
The inventory movement domain is implemented across:
- A core Eloquent model for movement records with enhanced relationships including delivery and vendor tracking, plus multi-item type support.
- A service layer that encapsulates business rules, balance updates, complex workflows, and multi-item processing capabilities.
- Database migrations defining the movement schema and foreign key relationships with proper constraints.
- Filament resources providing user-facing forms, tables, filters, conditional field visibility, and repeater-based bulk entry interfaces.
- Report generation services and controllers for PDF and Excel exports with filter preservation.
- Feature tests validating movement behavior, delivery traceability, vendor tracking, transfers, production consumption, UI flows, batch editing operations, multi-item transaction scenarios, and report generation with filter preservation.

```mermaid
graph TB
UI["Filament Resources"] --> Service["StockMovementService"]
Service --> Movement["InventoryMovement Model"]
Service --> Balance["InventoryBalance Model"]
Movement --> Item["Item"]
Movement --> Warehouse["Warehouse"]
Movement --> Delivery["Delivery"]
Movement --> Vendor["Vendor"]
Movement --> Batch["ProductionBatch"]
Movement --> Request["ItemRequest"]
Movement --> Opname["StockOpname"]
BulkActions["Bulk Transfer Actions"] --> Service
ExternalAPI["External API Integration"] --> Service
DeliveryService["DeliveryService"] --> Movement
BatchEditing["Batch Editing Interface"] --> Service
BatchRequirementService["BatchRequirementService"] --> ProductionBatch
RepeaterUI["Repeater-Based Multi-Entry UI"] --> Service
ReportGeneration["Report Generation & Filter Preservation"] --> ListPage["ListInventoryMovements"]
ListPage --> ReportService["StockTransactionReportService"]
ReportService --> PdfController["StockTransactionReportPdfController"]
ReportService --> ExcelController["StockTransactionReportExcelController"]
```

**Diagram sources**
- [InventoryMovementResource.php:45-59](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L45-L59)
- [InventoryBalanceResource.php:43-57](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L43-L57)
- [StockMovementService.php:16-17](file://app/Services/StockMovementService.php#L16-L17)
- [DeliveryService.php:15-16](file://app/Services/DeliveryService.php#L15-L16)
- [BatchRequirementService.php:8-14](file://app/Services/BatchRequirementService.php#L8-L14)
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)
- [StockTransactionReportService.php:20-121](file://app/Services/StockTransactionReportService.php#L20-L121)

**Section sources**
- [InventoryMovement.php:1-234](file://app/Models/InventoryMovement.php#L1-L234)
- [StockMovementService.php:1-581](file://app/Services/StockMovementService.php#L1-L581)
- [InventoryMovementResource.php:1-753](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L1-L753)
- [InventoryBalanceResource.php:1-445](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L1-L445)
- [ListInventoryMovements.php:1-69](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L1-L69)

## Core Components
- `InventoryMovement`: Represents a single stock change with type, item, warehouse, quantity, timestamps, references, optional links to production batches, stock opnames, item requests, parent movements, transfer groups, vendors for purchase tracking, and deliveries for outbound traceability. Now includes multi-item type support through `multiItemTypes()` and `supportsMultipleItems()` methods.
- `StockMovementService`: Encapsulates validation, creation, transfer logic, production output handling, batch operations, reversal, safe deletion, batch editing functionality, and multi-item processing through `recordMany()` method.
- `StockTransactionReportService`: Builds filtered reports from current table state, preserving all active filters, search terms, and date ranges for both PDF and Excel exports.
- `DeliveryService`: Manages delivery lifecycle and creates inventory movements with delivery traceability.
- `InventoryBalance`: Tracks current stock per item and warehouse; updated atomically by the service.
- `ProductionBatch`: Provides batch context for production output and material warehouse selection.
- `ItemRequest`: Links movements to approved or processed item requests.
- `Delivery`: Represents outbound shipments with associated inventory movements.
- `Vendor`: Represents suppliers for purchase transactions with active/inactive status management.
- `BatchRequirementService`: Handles batch requirement calculations and material snapshots.

Key responsibilities:
- Record incoming and outgoing movements safely with vendor attribution for purchases and delivery linkage for outbound shipments.
- Enforce positive quantities and non-negative balances.
- Create paired transfer movements with grouping.
- Automatically consume materials based on active item components when recording production output.
- Support deletion with full reversal and group-aware cleanup.
- Handle bulk operations across multiple items and warehouses.
- Track purchase transactions with vendor information and restrict inactive vendor selection.
- Maintain delivery traceability through foreign key relationships for complete outbound shipment tracking.
- Provide batch editing functionality for efficient production batch management without changing stock quantities.
- **Process multiple items in single transactions with automatic aggregation and validation**.
- **Support repeater-based UI for bulk item entry with dynamic form fields**.
- **Generate filtered reports that preserve active table filters, search terms, and date ranges**.

**Section sources**
- [InventoryMovement.php:13-100](file://app/Models/InventoryMovement.php#L13-L100)
- [StockMovementService.php:16-60](file://app/Services/StockMovementService.php#L16-L60)
- [StockTransactionReportService.php:20-121](file://app/Services/StockTransactionReportService.php#L20-L121)
- [DeliveryService.php:15-166](file://app/Services/DeliveryService.php#L15-L166)
- [Vendor.php:11-31](file://app/Models/Vendor.php#L11-L31)
- [BatchRequirementService.php:8-61](file://app/Services/BatchRequirementService.php#L8-L61)

## Architecture Overview
The movement lifecycle flows through the Filament resource into the service, which persists an `InventoryMovement` and updates `InventoryBalance`. Purchase transactions include vendor attribution, while delivery shipments create outbound movements linked to the originating delivery. Production output may create additional child movements for material consumption. Transfers create paired out/in movements grouped by UUID. Bulk transfers handle multiple items efficiently. Deletion reverses deltas and removes related movements. Batch editing allows updating production batch associations without affecting stock quantities. Multi-item transactions process multiple items in a single operation with automatic aggregation and validation. Report generation preserves all active table filters, search terms, and date ranges when creating PDF and Excel exports.

```mermaid
sequenceDiagram
participant User as "User"
participant Resource as "InventoryMovementResource"
participant EditPage as "EditInventoryMovement"
participant ListPage as "ListInventoryMovements"
participant ReportService as "StockTransactionReportService"
participant DeliveryService as "DeliveryService"
participant BulkAction as "Bulk Transfer Action"
participant CreatePage as "CreateInventoryMovement"
participant Service as "StockMovementService"
participant DB as "Database"
participant Balance as "InventoryBalance"
participant Movement as "InventoryMovement"
participant Delivery as "Delivery"
participant Vendor as "Vendor"
User->>Resource : Submit movement form (single or multi-item)
Resource->>CreatePage : Process form data
alt Multi-item transaction
CreatePage->>Service : recordMany(attributes)
Service->>DB : Start transaction
Service->>Movement : Create multiple movements
Service->>Balance : Apply deltas for all items
Service-->>CreatePage : Array of movements
else Single item transaction
CreatePage->>Service : record(attributes)
Service->>DB : Start transaction
Service->>Movement : Create single movement
Service->>Balance : Apply delta
Service-->>CreatePage : Movement instance
end
User->>ListPage : Click 'Cetak laporan' or 'Ekspor Excel'
ListPage->>ReportService : build(reportFilters())
ReportService->>DB : Query with preserved filters
ReportService-->>ListPage : Filtered report data
ListPage->>PDFController : Generate PDF with filters
ListPage->>ExcelController : Generate Excel with filters
User->>EditPage : Edit batch association
EditPage->>Service : updateBatch(movementIds, batchId)
Service->>Movement : Update production_batch_id only
User->>DeliveryService : Ship delivery
DeliveryService->>Service : record(out_delivery with delivery_id)
Service->>Movement : Create delivery-linked movement
DeliveryService->>Delivery : Update status to shipped
User->>BulkAction : Select multiple items
BulkAction->>Service : transferMany(attributes)
Service->>DB : Process all items in transaction
Service-->>BulkAction : Results summary
```

**Diagram sources**
- [InventoryMovementResource.php:61-285](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L61-L285)
- [InventoryBalanceResource.php:230-419](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L230-L419)
- [StockMovementService.php:23-60](file://app/Services/StockMovementService.php#L23-L60)
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)
- [StockTransactionReportService.php:25-121](file://app/Services/StockTransactionReportService.php#L25-L121)
- [DeliveryService.php:37-119](file://app/Services/DeliveryService.php#L37-L119)
- [CreateInventoryMovement.php:22-70](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L22-L70)

## Detailed Component Analysis

### InventoryMovement Model
The model defines movement types, direction helpers, labels, and relationships including delivery and vendor tracking. Now includes multi-item type support methods.

- Movement types:
  - Incoming: purchase, production output, transfer-in, adjustment-in.
  - Outgoing: production consumption, other-out, delivery-out, transfer-out, adjustment-out.
- Direction helpers:
  - `isIncoming()` classifies movement direction.
  - `isOutgoingType()` checks if a given type is outgoing.
- Signed quantity:
  - `getSignedQuantityAttribute()` returns negative values for outgoing movements.
- Relationships:
  - Belongs to item, warehouse, production batch, stock opname, item request, creator user, vendor, and delivery.
  - Parent-child relationship via `parent_movement_id` for automatic material consumption lines.
  - Transfer grouping via `transfer_group_id`.
- **Multi-item support**:
  - `multiItemTypes()` returns array of transaction types that support multiple items.
  - `supportsMultipleItems(?string $type)` validates if a transaction type supports multi-item processing.

```mermaid
classDiagram
class InventoryMovement {
+string type
+int item_id
+int warehouse_id
+decimal quantity
+int production_batch_id
+int stock_opname_id
+int item_request_id
+int delivery_id
+int vendor_id
+string transfer_group_id
+int parent_movement_id
+datetime occurred_at
+string reference
+string note
+int created_by
+isIncoming() bool
+isOutgoingType(type) bool
+getTypeLabelAttribute() string
+getSignedQuantityAttribute() float
+scopeIncoming(query) void
+scopeOutgoing(query) void
+multiItemTypes() array
+supportsMultipleItems(type) bool
}
class Item
class Warehouse
class ProductionBatch
class StockOpname
class ItemRequest
class Delivery
class Vendor
class User
InventoryMovement --> Item : "belongsTo"
InventoryMovement --> Warehouse : "belongsTo"
InventoryMovement --> ProductionBatch : "belongsTo"
InventoryMovement --> StockOpname : "belongsTo"
InventoryMovement --> ItemRequest : "belongsTo"
InventoryMovement --> Delivery : "belongsTo"
InventoryMovement --> Vendor : "belongsTo"
InventoryMovement --> User : "creator"
InventoryMovement --> InventoryMovement : "parentMovement / childMovements"
```

**Diagram sources**
- [InventoryMovement.php:28-100](file://app/Models/InventoryMovement.php#L28-L100)
- [InventoryMovement.php:105-233](file://app/Models/InventoryMovement.php#L105-L233)

**Section sources**
- [InventoryMovement.php:33-50](file://app/Models/InventoryMovement.php#L33-L50)
- [InventoryMovement.php:105-233](file://app/Models/InventoryMovement.php#L105-L233)

### StockMovementService Methods

#### Basic Movement Recording
- Validates positive quantity.
- Persists movement within a database transaction.
- Applies signed delta to `InventoryBalance`.
- Defaults timestamp and creator when not provided.
- Supports vendor attribution for purchase transactions and delivery linkage for outbound shipments.

Validation rules:
- Quantity must be greater than zero.
- Outgoing movements cannot reduce balance below zero.

Error handling:
- Throws `ValidationException` with localized messages for insufficient stock or invalid quantity.

```mermaid
flowchart TD
Start(["record(attributes)"]) --> ValidateQty["Validate positive quantity"]
ValidateQty --> TxStart["Start DB transaction"]
TxStart --> CreateMovement["Create InventoryMovement"]
CreateMovement --> ComputeDelta["Compute signed delta"]
ComputeDelta --> ApplyDelta["Apply delta to InventoryBalance"]
ApplyDelta --> TxCommit["Commit transaction"]
TxCommit --> ReturnMovement["Return movement"]
```

**Diagram sources**
- [StockMovementService.php:23-60](file://app/Services/StockMovementService.php#L23-L60)

**Section sources**
- [StockMovementService.php:23-60](file://app/Services/StockMovementService.php#L23-L60)

#### Multi-Item Transaction Processing
- Processes multiple items in a single transaction with shared attributes.
- Aggregates duplicate item rows into single quantities.
- Validates sufficient stock for all items before committing.
- Creates separate movements for each unique item.
- Supports production output with automatic component consumption.
- Excludes transfer and delivery types from multi-item processing.

Validation rules:
- At least one valid item with positive quantity required.
- All items must have sufficient stock for outgoing transactions.
- Duplicate item rows are automatically merged and summed.

```mermaid
flowchart TD
Start(["recordMany(attributes)"]) --> ValidateType["Validate transaction type"]
ValidateType --> AggregateItems["Aggregate item quantities"]
AggregateItems --> CheckEmpty{"Any valid items?"}
CheckEmpty --> |No| ThrowError["Throw ValidationException"]
CheckEmpty --> |Yes| CheckStock["Check stock for outgoing types"]
CheckStock --> ValidateComponents["Validate component consumption"]
ValidateComponents --> CommitTx["Start transaction"]
CommitTx --> LoopItems["For each unique item"]
LoopItems --> CreateMovement["Create individual movement"]
CreateMovement --> ApplyDelta["Apply delta to balance"]
ApplyDelta --> ReturnResults["Return array of movements"]
```

**Diagram sources**
- [StockMovementService.php:73-127](file://app/Services/StockMovementService.php#L73-L127)

**Section sources**
- [StockMovementService.php:73-127](file://app/Services/StockMovementService.php#L73-L127)

#### Warehouse Transfer
- Requires distinct origin and destination warehouses.
- Creates paired movements:
  - Transfer-out from origin.
  - Transfer-in to destination.
- Assigns a shared `transfer_group_id` to both movements.
- Updates balances atomically within a transaction.

Validation rules:
- Origin and destination must be provided and different.
- Outgoing transfer cannot exceed available stock.

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant Service as "StockMovementService"
participant Movement as "InventoryMovement"
participant Balance as "InventoryBalance"
Caller->>Service : transfer(attributes)
Service->>Service : Validate warehouses and quantity
Service->>Movement : Create transfer-out
Service->>Balance : Decrease origin balance
Service->>Movement : Create transfer-in
Service->>Balance : Increase destination balance
Service-->>Caller : [out, in]
```

**Diagram sources**
- [StockMovementService.php:147-201](file://app/Services/StockMovementService.php#L147-L201)

**Section sources**
- [StockMovementService.php:147-201](file://app/Services/StockMovementService.php#L147-L201)

#### Deletion and Reversal
- Deletes a movement and reverses its balance effect.
- If part of a transfer group, deletes both paired movements.
- Deletes child consumption movements first, then parent movements.
- Prevents deletion of incoming movements if reversing would make balance negative.

Validation rules:
- Cannot delete incoming movement if stock is already consumed beyond reversal capacity.

```mermaid
flowchart TD
Start(["delete(movement)"]) --> FindGroup{"Has transfer_group_id?"}
FindGroup --> |Yes| LoadGroup["Load all movements in group"]
FindGroup --> |No| Single["Use single movement"]
LoadGroup --> LoadChildren["Load child movements"]
Single --> LoadChildren
LoadChildren --> ReverseChildren["Reverse and delete children"]
ReverseChildren --> ReverseGroup["Reverse and delete group/single"]
ReverseGroup --> End(["Done"])
```

**Diagram sources**
- [StockMovementService.php:296-344](file://app/Services/StockMovementService.php#L296-L344)

**Section sources**
- [StockMovementService.php:296-344](file://app/Services/StockMovementService.php#L296-L344)

## Multi-Item Transaction System

### Type Support and Validation
The system now supports multi-item transactions for specific transaction types through model-level validation:

- **Supported Types**: Purchase, production output, other-out, transfer, adjustment-in, and adjustment-out.
- **Excluded Types**: Transfer-specific types (transfer_in, transfer_out) and delivery types are excluded from multi-item processing.
- **Model Methods**: `multiItemTypes()` returns supported types, `supportsMultipleItems()` provides runtime validation.

Business logic highlights:
- Form interface automatically switches between single-item and multi-item modes based on transaction type.
- Duplicate item entries are automatically aggregated and summed.
- Stock validation occurs for all items before any movements are created.
- Production output with multi-items triggers automatic component consumption validation.

```mermaid
flowchart TD
TransactionType["Transaction Type"] --> CheckSupport{"Supports Multiple Items?"}
CheckSupport --> |Yes| EnableRepeater["Enable Repeater UI"]
CheckSupport --> |No| DisableRepeater["Disable Repeater UI"]
EnableRepeater --> ProcessItems["Process Multiple Items"]
DisableRepeater --> ProcessSingle["Process Single Item"]
ProcessItems --> ValidateAll["Validate All Items"]
ValidateAll --> CreateMovements["Create Individual Movements"]
ProcessSingle --> CreateSingle["Create Single Movement"]
```

**Diagram sources**
- [InventoryMovement.php:160-175](file://app/Models/InventoryMovement.php#L160-L175)
- [InventoryMovementResource.php:491-495](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L491-L495)

**Section sources**
- [InventoryMovement.php:160-175](file://app/Models/InventoryMovement.php#L160-L175)
- [StockMovementService.php:73-127](file://app/Services/StockMovementService.php#L73-L127)

### Item Aggregation and Validation
The multi-item system includes sophisticated aggregation and validation logic:

- **Duplicate Handling**: Same item appearing multiple times in the form is automatically merged with quantities summed.
- **Validation Rules**: Each row must have a valid item ID and positive quantity.
- **Stock Checking**: For outgoing transactions, sufficient stock is verified for all items before committing.
- **Error Reporting**: Comprehensive error messages identify specific items with issues.

Validation behaviors:
- Empty item IDs or zero/negative quantities trigger validation errors.
- Insufficient stock for any item causes entire transaction rollback.
- Error messages include item codes and current vs. required quantities.

**Section sources**
- [StockMovementService.php:134-190](file://app/Services/StockMovementService.php#L134-L190)

## Repeater-Based Bulk Entry Interface

### Dynamic Form Interface
The Filament interface provides a sophisticated repeater-based form for bulk item entry:

- **Conditional Visibility**: Repeater appears only for transaction types that support multiple items.
- **Dynamic Fields**: Each repeater row contains item selection and quantity input.
- **Real-time Validation**: Field validation occurs as users enter data.
- **Helper Text**: Provides guidance about item entry and quantity merging behavior.

Form behaviors:
- Single item mode shows traditional item select field.
- Multi-item mode shows repeater with add/remove functionality.
- Transaction type changes automatically switch between modes.
- External production mode uses specialized interface for API-based entry.

```mermaid
flowchart TD
FormLoad["Form Load"] --> CheckType{"Transaction Type"}
CheckType --> |Multi-item Supported| ShowRepeater["Show Repeater Interface"]
CheckType --> |Single Item Only| ShowSingle["Show Single Item Field"]
ShowRepeater --> AddRows["Add Item Rows"]
AddRows --> EnterData["Enter Item & Quantity"]
EnterData --> ValidateFields["Validate Each Row"]
ValidateFields --> SubmitForm["Submit Form"]
SubmitForm --> ProcessMulti["Process Multiple Items"]
ShowSingle --> EnterSingle["Enter Single Item"]
EnterSingle --> SubmitSingle["Submit Single Item"]
SubmitSingle --> ProcessSingle["Process Single Item"]
```

**Diagram sources**
- [InventoryMovementResource.php:123-148](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L123-L148)
- [InventoryMovementResource.php:491-495](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L491-L495)

**Section sources**
- [InventoryMovementResource.php:123-148](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L123-L148)
- [CreateInventoryMovement.php:59-64](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L59-L64)

### Form Processing Logic
The create page handles both single and multi-item transactions seamlessly:

- **Automatic Detection**: Detects whether form contains repeater data or single item data.
- **Service Routing**: Routes to appropriate service method (`recordMany()` vs `record()`).
- **Notification Handling**: Shows appropriate success notifications for single vs. multiple movements.
- **Error Prefixing**: Ensures validation errors are properly prefixed for repeater fields.

Processing flow:
1. Check if form contains `items` array (multi-item mode).
2. Call `recordMany()` for multi-item transactions.
3. Fall back to `record()` for single item transactions.
4. Handle production output special cases.
5. Display appropriate success message based on movement count.

**Section sources**
- [CreateInventoryMovement.php:22-70](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L22-L70)

## Report Generation and Filter Preservation

### Enhanced List Page Actions
The inventory movements list page now includes two new header actions that preserve all active table filters, search terms, and date ranges when generating reports:

- **'Cetak laporan' (Print Report)**: Generates a PDF report with all current filters applied.
- **'Ekspor Excel' (Export Excel)**: Creates an Excel spreadsheet export with identical filtering.

Both actions use URL parameters to maintain filter state across the report generation process.

```mermaid
flowchart TD
UserClick["User clicks action button"] --> GetURL["Get report/export URL"]
GetURL --> ExtractFilters["Extract active table filters"]
ExtractFilters --> BuildQuery["Build query with preserved filters"]
BuildQuery --> GenerateReport["Generate PDF or Excel"]
GenerateReport --> Download["Download filtered report"]
```

**Diagram sources**
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)

### Filter Preservation Mechanism
The system preserves all active table state when generating reports through a comprehensive filter extraction mechanism:

- **Table Filters**: Division, type, warehouse, item, vendor, and production batch filters.
- **Date Range Filters**: From and until date range selections.
- **Search Terms**: Global search text applied to the table.
- **Filter Mapping**: Converts Filament table filter structure to query parameters.

Filter preservation ensures that reports accurately reflect the currently displayed data in the inventory movements table.

**Section sources**
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)

### StockTransactionReportService
The report service builds filtered reports from the current table state:

- **Query Building**: Constructs Eloquent queries with all active filters.
- **Data Aggregation**: Calculates summaries by type, warehouse, and totals.
- **Filter Labeling**: Converts filter IDs to human-readable labels.
- **Period Calculation**: Determines reporting period from date filters.

The service maintains consistency between what users see in the table and what appears in generated reports.

```mermaid
flowchart TD
InputFilters["Input filters from table state"] --> BuildQuery["Build Eloquent query"]
BuildQuery --> ApplyFilters["Apply all active filters"]
ApplyFilters --> ExecuteQuery["Execute query with eager loading"]
ExecuteQuery --> AggregateData["Aggregate by type and warehouse"]
AggregateData --> BuildLabels["Convert IDs to labels"]
BuildLabels --> ReturnReport["Return complete report data"]
```

**Diagram sources**
- [StockTransactionReportService.php:25-121](file://app/Services/StockTransactionReportService.php#L25-L121)

**Section sources**
- [StockTransactionReportService.php:25-121](file://app/Services/StockTransactionReportService.php#L25-L121)

### PDF and Excel Controllers
Dedicated controllers handle report generation with filter preservation:

- **PDF Controller**: Uses DomPDF to generate landscape A4 PDF documents.
- **Excel Controller**: Streams Excel files with proper MIME types.
- **Filter Passing**: Both controllers accept the same filter parameters.
- **User Attribution**: Includes generated_by field with authenticated user name.

Both controllers use the same underlying report service, ensuring consistent filtering logic across formats.

**Section sources**
- [StockTransactionReportPdfController.php:12-31](file://app/Http/Controllers/StockTransactionReportPdfController.php#L12-L31)
- [StockTransactionReportExcelController.php:12-36](file://app/Http/Controllers/StockTransactionReportExcelController.php#L12-L36)

### Route Configuration
Routes are configured in the AdminPanelProvider to support both report endpoints:

- **PDF Route**: `/laporan/transaksi-stok` mapped to `stock-transactions.report`.
- **Excel Route**: `/laporan/transaksi-stok/excel` mapped to `stock-transactions.excel`.
- **Filter Parameters**: Both routes accept query parameters for filter preservation.

**Section sources**
- [AdminPanelProvider.php:84-87](file://app/Providers/Filament/AdminPanelProvider.php#L84-L87)

## Delivery Traceability Integration

### Delivery Relationship and Foreign Key Constraints
The system now includes comprehensive delivery traceability for outbound shipments:

- **Foreign Key Relationship**: `delivery_id` column added to `inventory_movements` table with null-on-delete behavior.
- **Model Relationship**: `InventoryMovement` has a `belongsTo(Delivery::class)` relationship.
- **Delivery Model**: Includes `hasMany(InventoryMovement::class)` relationship for bidirectional access.
- **Null-on Delete Behavior**: Allows delivery deletion without cascading to movements, maintaining audit trail integrity.

Database schema changes:
- Added `delivery_id` nullable foreign key column after `item_request_id`.
- Configured `nullOnDelete()` to preserve movement history even if delivery is deleted.
- Maintains referential integrity while allowing null values for non-delivery transactions.

```mermaid
erDiagram
INVENTORY_MOVEMENTS ||--o{ DELIVERIES : belongs_to
DELIVERIES ||--o{ INVENTORY_MOVEMENTS : has_many
INVENTORY_MOVEMENTS {
int id PK
int delivery_id FK
string type
decimal quantity
}
DELIVERIES {
int id PK
string code
string recipient_name
string status
}
```

**Diagram sources**
- [2026_11_27_000003_add_delivery_id_to_inventory_movements_table.php:14-20](file://database/migrations/2026_11_27_000003_add_delivery_id_to_inventory_movements_table.php#L14-L20)
- [InventoryMovement.php:91-94](file://app/Models/InventoryMovement.php#L91-L94)
- [Delivery.php:79-82](file://app/Models/Delivery.php#L79-L82)

### Delivery Shipment Workflow
When a delivery is shipped, the system automatically creates inventory movements with delivery traceability:

- **Automatic Movement Creation**: `DeliveryService::ship()` creates outbound movements for each delivery line.
- **Delivery Linkage**: Each movement is linked to its originating delivery via `delivery_id`.
- **Reference Propagation**: Delivery code is used as movement reference for easy cross-referencing.
- **Status Management**: Delivery status transitions from draft to shipped upon successful movement creation.
- **Cancellation Support**: Cancelled deliveries reverse their associated movements.

Business logic highlights:
- Uses `TYPE_OUT_DELIVERY` for delivery-related movements.
- Sets occurrence timestamp consistently across all delivery movements.
- Includes recipient name in movement notes for context.
- Validates stock availability before creating movements.
- Maintains atomicity through database transactions.

```mermaid
sequenceDiagram
participant DeliveryService as "DeliveryService"
participant StockService as "StockMovementService"
participant Movement as "InventoryMovement"
participant Delivery as "Delivery"
DeliveryService->>DeliveryService : Validate delivery and stock
DeliveryService->>StockService : record(out_delivery with delivery_id)
StockService->>Movement : Create movement with delivery_id
StockService->>Movement : Set reference = delivery.code
StockService->>Delivery : Update status to shipped
DeliveryService->>DeliveryService : Set shipped_at and shipped_by
```

**Diagram sources**
- [DeliveryService.php:37-119](file://app/Services/DeliveryService.php#L37-L119)
- [StockMovementService.php:23-60](file://app/Services/StockMovementService.php#L23-L60)

**Section sources**
- [DeliveryService.php:37-119](file://app/Services/DeliveryService.php#L37-L119)
- [DeliveryTest.php:78-85](file://tests/Feature/DeliveryTest.php#L78-L85)

### Delivery Relation Manager
The Filament interface provides comprehensive delivery-to-movement traceability:

- **Relation Manager**: Dedicated view showing all movements associated with a delivery.
- **Movement Details**: Displays movement type, item details, quantity, warehouse, and reference.
- **Audit Trail**: Shows creator information and timestamps for complete traceability.
- **Bidirectional Navigation**: Easy navigation from delivery to movements and vice versa.

Interface features:
- Automatic loading of delivery-associated movements.
- Formatted display of movement types with color coding.
- Searchable and sortable columns for efficient data exploration.
- Integration with delivery status and workflow.

**Section sources**
- [MovementsRelationManager.php:10-47](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L47)

## Vendor Tracking Integration

### Vendor Relationship and Foreign Key Constraints
The system includes comprehensive vendor tracking for purchase transactions:

- **Foreign Key Relationship**: `vendor_id` column added to `inventory_movements` table with restrictive delete behavior.
- **Model Relationship**: `InventoryMovement` has a `belongsTo(Vendor::class)` relationship.
- **Vendor Model**: Includes `hasMany(InventoryMovement::class)` relationship for bidirectional access.
- **Restrictive Delete Behavior**: Prevents deletion of vendors that have associated purchase transactions.

Database schema changes:
- Added `vendor_id` nullable foreign key column after `item_request_id`.
- Configured `restrictOnDelete()` to prevent vendor deletion when linked to movements.
- Maintains referential integrity while allowing null values for non-purchase transactions.

```mermaid
erDiagram
INVENTORY_MOVEMENTS ||--o{ VENDORS : belongs_to
VENDORS ||--o{ INVENTORY_MOVEMENTS : has_many
INVENTORY_MOVEMENTS {
int id PK
int vendor_id FK
string type
decimal quantity
}
VENDORS {
int id PK
string code
string name
boolean is_active
}
```

**Diagram sources**
- [2026_11_26_000003_add_vendor_id_to_inventory_movements_table.php:11-17](file://database/migrations/2026_11_26_000003_add_vendor_id_to_inventory_movements_table.php#L11-L17)
- [InventoryMovement.php:96-99](file://app/Models/InventoryMovement.php#L96-L99)
- [Vendor.php:27-31](file://app/Models/Vendor.php#L27-L31)

### Conditional Form Visibility
The Filament interface provides conditional vendor field visibility:

- **Purchase Type Only**: Vendor field is only visible when transaction type is `TYPE_IN_PURCHASE`.
- **Active Vendors Only**: Form queries only active vendors (`where('is_active', true)`).
- **Searchable Interface**: Vendor field supports search by code and name with preload functionality.
- **Helper Text**: Provides guidance about supplier selection for purchase transactions.

Form behavior:
- Vendor field automatically hides when changing from purchase to other transaction types.
- Inactive vendors are filtered out from form selection but remain filterable in lists.
- Changing transaction type clears hidden vendor field to prevent data leakage.

**Section sources**
- [InventoryMovementResource.php:100-111](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L100-L111)
- [StockMovementTest.php:230-250](file://tests/Feature/StockMovementTest.php#L230-L250)
- [StockMovementTest.php:252-277](file://tests/Feature/StockMovementTest.php#L252-L277)

### Vendor Filtering and Display
The system supports comprehensive vendor-based operations:

- **Table Column**: Vendor name displayed in movement list with placeholder for non-purchase transactions.
- **Filter Support**: Movements can be filtered by vendor, including inactive vendors.
- **Bidirectional Access**: Easy navigation from vendor to their purchase movements and vice versa.
- **Code Display**: Vendor codes displayed alongside names in form selections for better identification.

**Section sources**
- [InventoryMovementResource.php:345-349](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L345-L349)
- [InventoryMovementResource.php:380-384](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L380-L384)
- [StockMovementTest.php:279-290](file://tests/Feature/StockMovementTest.php#L279-L290)

## Production Batch Integration

### Automatic Material Consumption
When a production batch is selected and the product has active components:
- Calculates required material quantities based on component ratios and output quantity.
- Checks available stock in the batch's material warehouse.
- If any material is short, throws a validation error listing shortages.
- Creates the production output movement and linked child movements for each consumed material.
- Sets `parent_movement_id` to link consumption lines to the output line.

Business logic highlights:
- Uses active components only.
- Rounds material requirements to three decimal places.
- Falls back to basic recording when no batch or components are present.
- Supports disabling automatic consumption via `consume_components` toggle.

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant Service as "StockMovementService"
participant Item as "Item"
participant Batch as "ProductionBatch"
participant Balance as "InventoryBalance"
participant Movement as "InventoryMovement"
Caller->>Service : recordProductionOutput(attributes)
Service->>Item : Load item with components
Service->>Batch : Load batch if provided
alt Has batch and active components
Service->>Service : Calculate required materials
Service->>Balance : Check on-hand for each material
alt Insufficient material
Service-->>Caller : ValidationException(shortages)
else Sufficient material
Service->>Movement : Create output movement
loop For each component
Service->>Movement : Create child consumption movement
end
Service-->>Caller : Output movement
end
else No batch or components
Service->>Movement : Create basic movement
Service-->>Caller : Movement
end
```

**Diagram sources**
- [StockMovementService.php:68-139](file://app/Services/StockMovementService.php#L68-L139)

**Section sources**
- [StockMovementService.php:68-139](file://app/Services/StockMovementService.php#L68-L139)

### External API Integration
The system supports pulling production output from external APIs:
- Integrates with external barang api to fetch finished goods.
- Supports batch-based or variant-based selection.
- Maps external variants to internal items.
- Creates movements and tracks synced external units.
- Handles date ranges and status filtering.

Form behaviors:
- Shows external mode fields when source_external is enabled.
- Displays real-time previews of available units.
- Allows manual quantity adjustment for batch pulls.
- Provides detailed component consumption previews with stock status indicators.

**Section sources**
- [InventoryMovementResource.php:73-270](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L73-L270)
- [InventoryMovementResource.php:390-581](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L390-L581)

## Batch Editing Functionality

### Individual Record Editing Page
The system provides a dedicated editing page for individual inventory movements that allows updating production batch associations without changing stock quantities:

- **Dedicated Edit Page**: `EditInventoryMovement` extends Filament's `EditRecord` with specialized batch editing functionality.
- **Read-Only Transaction Details**: Displays transaction type, date, item, warehouse, quantity, and current batch as read-only entries.
- **Batch Selection Interface**: Provides searchable dropdown for production batch selection with helper text explaining batch changes don't affect stock.
- **Validation Rules**: Prevents assignment of cancelled batches while preserving existing cancelled batch associations.
- **Service Integration**: Uses `StockMovementService::updateBatch()` method for efficient batch association updates.

```mermaid
sequenceDiagram
participant User as "User"
participant EditPage as "EditInventoryMovement"
participant Service as "StockMovementService"
participant Movement as "InventoryMovement"
User->>EditPage : Navigate to edit page
EditPage->>EditPage : Load transaction details (read-only)
EditPage->>EditPage : Load available batches (excluding cancelled)
User->>EditPage : Select new batch or remove batch
EditPage->>Service : updateBatch([movementId], batchId)
Service->>Movement : Update production_batch_id only
Service-->>EditPage : Success response
EditPage->>EditPage : Show success notification
```

**Diagram sources**
- [EditInventoryMovement.php:16-104](file://app/Filament/Resources/InventoryMovements/Pages/EditInventoryMovement.php#L16-L104)
- [StockMovementService.php:332-359](file://app/Services/StockMovementService.php#L332-L359)

### Bulk Batch Editing Interface
The system includes comprehensive bulk editing capabilities for production batches across multiple inventory movements:

- **Bulk Action**: Integrated into inventory movements list toolbar with modal interface.
- **Toggle-Based Interface**: Toggle switch to either add batch to selected movements or remove batch from selected movements.
- **Conditional Field Visibility**: Batch selection field appears only when adding batch (not removing).
- **Validation Integration**: Prevents assignment of cancelled batches and requires batch selection when adding.
- **Service Layer Method**: Uses `StockMovementService::updateBatch()` for efficient bulk updates.

```mermaid
flowchart TD
Start(["Bulk Edit Batch Action"]) --> ShowModal["Show Modal Dialog"]
ShowModal --> ToggleChoice{"Remove batch?"}
ToggleChoice --> |Yes| RemoveMode["Enable remove mode"]
ToggleChoice --> |No| AddMode["Enable batch selection"]
RemoveMode --> ValidateSelection["Validate selected movements"]
AddMode --> ValidateBatch["Validate batch selection"]
ValidateSelection --> ExecuteUpdate["Execute batch removal"]
ValidateBatch --> ExecuteUpdate
ExecuteUpdate --> ShowNotification["Show success notification"]
```

**Diagram sources**
- [InventoryMovementResource.php:447-493](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L447-L493)
- [StockMovementService.php:332-359](file://app/Services/StockMovementService.php#L332-L359)

### Batch Requirement Service
The `BatchRequirementService` handles batch requirement calculations and material snapshots:

- **BOM-Based Calculations**: Recalculates material requirements based on bill of materials (BOM) for each product in the batch.
- **Component Aggregation**: Aggregates material requirements across all products in a batch.
- **Snapshot Storage**: Stores calculated requirements as snapshots in `production_batch_materials` table.
- **Transaction Safety**: Uses database transactions to ensure consistency during recalculation.
- **Automatic Trigger**: Called automatically when production batches are edited to keep requirements up-to-date.

```mermaid
sequenceDiagram
participant EditPage as "EditProductionBatch"
participant Service as "BatchRequirementService"
participant Batch as "ProductionBatch"
participant DB as "Database"
EditPage->>Service : recalculate(batch)
Service->>Batch : Load items with components
Service->>Service : Calculate requirements per component
Service->>DB : Start transaction
Service->>DB : Update existing material requirements
Service->>DB : Create new material requirements
Service->>DB : Delete obsolete material requirements
Service->>DB : Commit transaction
```

**Diagram sources**
- [EditProductionBatch.php:13-16](file://app/Filament/Resources/ProductionBatches/Pages/EditProductionBatch.php#L13-L16)
- [BatchRequirementService.php:14-59](file://app/Services/BatchRequirementService.php#L14-L59)

### Production Batch Options and Validation
The system provides sophisticated batch selection and validation logic:

- **Selectable Options**: `ProductionBatch::selectableOptions()` method provides filtered batch options excluding cancelled batches while preserving current batch associations.
- **Current Batch Preservation**: When editing existing movements, cancelled batches remain selectable to maintain existing associations.
- **Validation Helper**: `validateSelectable()` method provides reusable validation for batch selection with appropriate error messages.
- **Status Label Integration**: Batch options include status labels for better user understanding.

**Section sources**
- [EditInventoryMovement.php:16-104](file://app/Filament/Resources/InventoryMovements/Pages/EditInventoryMovement.php#L16-L104)
- [InventoryMovementResource.php:447-493](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L447-L493)
- [StockMovementService.php:332-374](file://app/Services/StockMovementService.php#L332-L374)
- [BatchRequirementService.php:8-61](file://app/Services/BatchRequirementService.php#L8-L61)
- [ProductionBatch.php:71-115](file://app/Models/ProductionBatch.php#L71-L115)

## Bulk Transfer Operations

### Multi-Item Transfer System
The bulk transfer system allows transferring multiple items from different origin warehouses to a single destination:
- Accepts multiple items with quantities.
- Aggregates quantities per item and origin warehouse.
- Validates stock availability across all items before committing.
- Generates paired movements per item with a generated reference.
- Each item batch gets its own transfer group.
- Groups items by origin warehouse for efficient processing.

Validation rules:
- At least one valid item with positive quantity.
- All items must have sufficient stock; otherwise, roll back entire operation.
- Destination warehouse must be different from all origin warehouses.

```mermaid
flowchart TD
Start(["transferMany(attributes)"]) --> ValidateWarehouses["Validate origin/destination"]
ValidateWarehouses --> AggregateItems["Aggregate quantities per item"]
AggregateItems --> CheckEmpty{"Any valid items?"}
CheckEmpty --> |No| ThrowError["Throw ValidationException"]
CheckEmpty --> |Yes| CheckStock["Check on-hand for each item"]
CheckStock --> Shortage{"Any shortage?"}
Shortage --> |Yes| ThrowShortage["Throw ValidationException(shortages)"]
Shortage --> |No| CommitTx["Start transaction"]
CommitTx --> GroupByOrigin["Group items by origin warehouse"]
GroupByOrigin --> LoopOrigins["For each origin warehouse"]
LoopOrigins --> LoopItems["For each item: call transfer()"]
LoopItems --> ReturnResults["Return array of paired movements"]
```

**Diagram sources**
- [StockMovementService.php:209-290](file://app/Services/StockMovementService.php#L209-L290)

**Section sources**
- [StockMovementService.php:209-290](file://app/Services/StockMovementService.php#L209-L290)

### Filament Bulk Transfer Interface
The Filament interface provides a comprehensive bulk transfer experience:
- Selectable table rows with visual indicators.
- Modal dialog with destination warehouse selection.
- Editable quantities with real-time validation.
- Automatic grouping by origin warehouse.
- Progress feedback and error handling.
- Success notifications with summary statistics.

**Section sources**
- [InventoryBalanceResource.php:230-419](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L230-L419)

## Enhanced Filtering Capabilities

### Inventory Movements Filtering
The inventory movements list includes comprehensive filtering options:
- Type filter for movement categories.
- Warehouse filter for location-based queries.
- Item filter for product-specific searches.
- **Vendor filter for supplier-based tracking**.
- Production batch filter for batch-specific tracking.
- Searchable and preloaded dropdowns for performance.
- **Date range filter for temporal queries**.

### Stock Card Filtering
The stock card page provides advanced filtering:
- Item filter for specific product tracking.
- Warehouse filter for location-based views.
- Production batch filter for batch-specific analysis.
- Running balance calculations with window functions.
- Real-time balance updates based on movement history.

```mermaid
graph LR
Filter["Filters"] --> Type["Movement Type"]
Filter --> Warehouse["Warehouse"]
Filter --> Item["Item"]
Filter --> Vendor["Vendor"]
Filter --> Delivery["Delivery"]
Filter --> Batch["Production Batch"]
Filter --> Status["Stock Status"]
Filter --> DateRange["Date Range"]
```

**Diagram sources**
- [InventoryMovementResource.php:345-362](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L345-L362)
- [StockCard.php:104-122](file://app/Filament/Pages/StockCard.php#L104-L122)
- [InventoryBalanceResource.php:210-215](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L210-L215)

**Section sources**
- [InventoryMovementResource.php:345-362](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L345-L362)
- [StockCard.php:104-122](file://app/Filament/Pages/StockCard.php#L104-L122)
- [InventoryBalanceResource.php:82-101](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L82-L101)

## Dependency Analysis
The service depends on models and uses transactions to ensure consistency. The resource depends on the service for persistence and validation. Tests validate both programmatic and UI-driven flows. The bulk transfer system integrates with the Filament framework for user interaction. Vendor tracking adds another dependency layer for purchase transaction management. Delivery traceability provides outbound shipment tracking capabilities. Batch editing functionality adds dependencies on production batch management and requirement calculation services. Multi-item functionality adds dependencies on repeater-based form processing and item aggregation logic. Report generation adds dependencies on filter preservation and report building services.

```mermaid
graph LR
Resource["InventoryMovementResource"] --> Service["StockMovementService"]
BulkResource["InventoryBalanceResource"] --> Service
DeliveryService["DeliveryService"] --> Service
EditPage["EditInventoryMovement"] --> Service
BatchEditing["Batch Editing Interface"] --> Service
CreatePage["CreateInventoryMovement"] --> Service
MultiItemUI["Multi-Item UI"] --> Service
ListPage["ListInventoryMovements"] --> ReportService["StockTransactionReportService"]
ReportService --> PdfController["StockTransactionReportPdfController"]
ReportService --> ExcelController["StockTransactionReportExcelController"]
Service --> Movement["InventoryMovement"]
Service --> Balance["InventoryBalance"]
Movement --> Item["Item"]
Movement --> Warehouse["Warehouse"]
Movement --> Delivery["Delivery"]
Movement --> Vendor["Vendor"]
Movement --> Batch["ProductionBatch"]
Movement --> Request["ItemRequest"]
BatchRequirementService["BatchRequirementService"] --> ProductionBatch
Tests["StockMovementTest / MassStockTransferTest / DeliveryTest / InventoryMovementBatchEditTest / StockTransactionReportTest"] --> Service
Tests --> Resource
Tests --> BulkResource
Tests --> EditPage
Tests --> CreatePage
Tests --> ListPage
```

**Diagram sources**
- [InventoryMovementResource.php:45-59](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L45-L59)
- [InventoryBalanceResource.php:43-57](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L43-L57)
- [StockMovementService.php:16-17](file://app/Services/StockMovementService.php#L16-L17)
- [DeliveryService.php:15-16](file://app/Services/DeliveryService.php#L15-L16)
- [EditInventoryMovement.php:16-104](file://app/Filament/Resources/InventoryMovements/Pages/EditInventoryMovement.php#L16-L104)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)
- [StockTransactionReportService.php:20-121](file://app/Services/StockTransactionReportService.php#L20-L121)
- [BatchRequirementService.php:8-14](file://app/Services/BatchRequirementService.php#L8-L14)

**Section sources**
- [StockMovementService.php:16-60](file://app/Services/StockMovementService.php#L16-L60)
- [InventoryMovementResource.php:45-59](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L45-L59)
- [InventoryBalanceResource.php:43-57](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L43-L57)
- [DeliveryService.php:15-166](file://app/Services/DeliveryService.php#L15-L166)
- [EditInventoryMovement.php:16-104](file://app/Filament/Resources/InventoryMovements/Pages/EditInventoryMovement.php#L16-L104)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)
- [ListInventoryMovements.php:14-67](file://app/Filament/Resources/InventoryMovements/Pages/ListInventoryMovements.php#L14-L67)
- [StockTransactionReportService.php:20-121](file://app/Services/StockTransactionReportService.php#L20-L121)
- [BatchRequirementService.php:8-61](file://app/Services/BatchRequirementService.php#L8-L61)

## Performance Considerations
- Transactions: All movement creation, transfer, and deletion operations use database transactions to maintain consistency.
- Locking: Balance updates use row locking to prevent race conditions during concurrent writes.
- Indexing: Composite indexes on item, warehouse, and occurrence time support common queries like stock cards and movement histories.
- Precision: Quantities are stored with three decimal places to avoid rounding issues in production calculations.
- Bulk Operations: Bulk transfers process items efficiently by grouping by origin warehouse and using single transactions.
- Query Optimization: Filters use eager loading and indexed relationships for optimal performance.
- **Vendor Queries**: Active vendor filtering reduces query overhead in forms while maintaining full vendor access in reports.
- **Delivery Queries**: Null-safe delivery relationships maintain performance for non-delivery movements.
- **Batch Operations**: Batch editing uses efficient bulk updates without recalculating stock balances.
- **Requirement Calculations**: Batch requirement calculations are optimized with transaction safety and selective updates.
- **Multi-Item Processing**: Item aggregation and validation occur in memory before database operations to minimize round trips.
- **Form Rendering**: Repeater fields use lazy loading for item selection to improve form performance.
- **Report Generation**: Filter preservation uses efficient query building with eager loading to minimize database calls.
- **Filter Caching**: Table filters are cached in session state to avoid repeated filter extraction.

Recommendations:
- Keep movement queries scoped by item, warehouse, and date ranges for optimal performance.
- Use batched operations where possible to reduce round trips.
- Monitor lock contention under high concurrency and consider queueing heavy background jobs if needed.
- Leverage the bulk transfer system for large-scale warehouse reorganizations.
- Utilize vendor filtering for supply chain analysis and reporting.
- Use delivery traceability for outbound shipment auditing and reconciliation.
- Use batch editing for efficient production batch management without affecting stock calculations.
- Leverage batch requirement service for automated material planning and BOM management.
- Use multi-item transactions for bulk purchase and adjustment operations to reduce form submissions.
- Optimize repeater field usage for large item lists to maintain responsive UI performance.
- **Use report generation with preserved filters for accurate data export without manual re-filtering**.
- **Optimize report queries with appropriate indexing for large datasets**.

## Troubleshooting Guide
Common issues and resolutions:
- Insufficient stock on outgoing movement:
  - Cause: Attempting to decrease balance below zero.
  - Resolution: Verify available stock and adjust quantity or source warehouse.
- Invalid quantity:
  - Cause: Zero or negative quantity submitted.
  - Resolution: Ensure quantity is greater than zero.
- Transfer validation errors:
  - Cause: Missing or identical origin/destination warehouses.
  - Resolution: Provide distinct warehouses for transfer.
- Mass transfer rollback:
  - Cause: One item lacks sufficient stock.
  - Resolution: Correct quantities or stock levels; retry the batch.
- Deletion blocked:
  - Cause: Reversing an incoming movement would make balance negative.
  - Resolution: Reverse downstream outgoing movements first or adjust stock.
- Material shortage in production:
  - Cause: Insufficient materials in batch warehouse.
  - Resolution: Check material stock levels or adjust production quantity.
- Bulk transfer destination conflicts:
  - Cause: Destination warehouse matches an origin warehouse.
  - Resolution: Select a different destination warehouse.
- **Inactive vendor selection**:
  - Cause: Attempting to select inactive vendor for purchase transaction.
  - Resolution: Select an active vendor or activate the vendor first.
- **Vendor deletion prevention**:
  - Cause: Trying to delete vendor with associated purchase transactions.
  - Resolution: Remove or reassign purchase transactions before deleting vendor.
- **Delivery shipment failures**:
  - Cause: Insufficient stock for delivery items.
  - Resolution: Check stock levels and adjust delivery quantities.
- **Delivery cancellation issues**:
  - Cause: Attempting to cancel already cancelled delivery.
  - Resolution: Verify delivery status before attempting cancellation.
- **Batch editing validation errors**:
  - Cause: Attempting to assign cancelled batch to movement.
  - Resolution: Select an active batch or remove batch association.
- **Batch requirement calculation issues**:
  - Cause: Missing or invalid BOM components.
  - Resolution: Verify component mappings and ensure all required data is present.
- **Individual batch edit page errors**:
  - Cause: Invalid batch selection or missing transaction data.
  - Resolution: Verify batch exists and is not cancelled, check transaction integrity.
- **Multi-item transaction errors**:
  - Cause: Invalid item ID, zero quantity, or insufficient stock for any item.
  - Resolution: Check each item row for valid data and sufficient stock.
- **Repeater form issues**:
  - Cause: Transaction type doesn't support multi-item mode or form validation errors.
  - Resolution: Verify transaction type supports multiple items and fix form field errors.
- **Item aggregation problems**:
  - Cause: Duplicate item rows causing unexpected quantity sums.
  - Resolution: Review item entries and understand that duplicates are automatically merged.
- **Report generation issues**:
  - Cause: Filter preservation not working correctly or empty reports.
  - Resolution: Verify table filters are active and check query parameter passing.
- **Filter preservation problems**:
  - Cause: Filters not being extracted from table state or URL parameters not passed correctly.
  - Resolution: Check table filter structure and verify route parameter mapping.
- **PDF/Excel export failures**:
  - Cause: Missing filter parameters or service initialization errors.
  - Resolution: Verify controller receives all required filter parameters and service is properly injected.

Evidence from tests:
- Outgoing movement rejection when stock is insufficient.
- Deletion of already-consumed incoming movement shows a clear error message.
- Mass transfer rolls back entirely when any item is short.
- Production output validation prevents material shortages.
- Bulk transfer validation ensures destination warehouse uniqueness.
- **Inactive vendor cannot be selected for new purchase transactions**.
- **Changing transaction type does not save hidden vendor field**.
- **Transactions can be filtered by vendor even when inactive**.
- **Delivery shipments create movements with correct delivery_id linkage**.
- **Delivery cancellation reverses associated movements**.
- **Batch editing preserves transaction quantities while updating batch associations**.
- **Cancelled batches cannot be assigned to new transactions**.
- **Existing cancelled batch associations are preserved when unchanged**.
- **Bulk batch editing validates batch selection and provides appropriate error messages**.
- **Batch requirement service maintains data consistency through transactions**.
- **Multiple items can be recorded in one purchase transaction**.
- **Duplicate item rows in one transaction are merged**.
- **Multiple item outgoing transaction is rolled back when one item lacks stock**.
- **Purchase transaction can be created with a vendor**.
- **Stock movement service preserves the purchase vendor**.
- **Report URLs preserve division, warehouse, and date range filters**.
- **Excel export URLs contain the same filter parameters as PDF reports**.
- **Report documents render only filtered content**.
- **Excel reports match PDF sections and filters**.
- **Authenticated users can download both PDF and Excel reports**.

**Section sources**
- [StockMovementService.php:321-344](file://app/Services/StockMovementService.php#L321-L344)
- [StockMovementService.php:358-387](file://app/Services/StockMovementService.php#L358-L387)
- [StockMovementService.php:332-374](file://app/Services/StockMovementService.php#L332-L374)
- [StockMovementTest.php:70-84](file://tests/Feature/StockMovementTest.php#L70-L84)
- [StockMovementTest.php:750-778](file://tests/Feature/StockMovementTest.php#L750-L778)
- [MassStockTransferTest.php:64-99](file://tests/Feature/MassStockTransferTest.php#L64-L99)
- [StockMovementTest.php:230-250](file://tests/Feature/StockMovementTest.php#L230-L250)
- [StockMovementTest.php:252-277](file://tests/Feature/StockMovementTest.php#L252-L277)
- [StockMovementTest.php:279-290](file://tests/Feature/StockMovementTest.php#L279-L290)
- [DeliveryTest.php:78-85](file://tests/Feature/DeliveryTest.php#L78-L85)
- [InventoryMovementBatchEditTest.php:26-179](file://tests/Feature/InventoryMovementBatchEditTest.php#L26-L179)
- [StockMovementTest.php:185-236](file://tests/Feature/StockMovementTest.php#L185-L236)
- [StockMovementTest.php:238-271](file://tests/Feature/StockMovementTest.php#L238-271)
- [StockTransactionReportTest.php:160-180](file://tests/Feature/StockTransactionReportTest.php#L160-L180)
- [StockTransactionReportTest.php:182-227](file://tests/Feature/StockTransactionReportTest.php#L182-L227)

## Conclusion
The inventory movement system centers on a robust `InventoryMovement` model and a comprehensive `StockMovementService`. Recent enhancements include sophisticated multi-item transaction capabilities with repeater-based UI for bulk item entry, enhanced production batch integration with automatic material consumption and external API support, comprehensive bulk transfer operations for efficient multi-item warehouse management, improved filtering capabilities for better data exploration, comprehensive vendor tracking for purchase transactions, delivery traceability for complete outbound shipment tracking, comprehensive batch editing functionality for efficient production batch management, and advanced report generation with filter preservation for both PDF and Excel exports. The multi-item transaction system provides both model-level type validation through `multiItemTypes()` and `supportsMultipleItems()` methods and service-level processing through `recordMany()` method, enabling efficient bulk operations while maintaining data integrity. The batch editing functionality provides both individual record editing pages and bulk editing interfaces that allow updating production batch associations without affecting stock quantities, while the batch requirement service automates material planning and BOM management. The delivery traceability feature provides end-to-end visibility from delivery documents to inventory movements with foreign key relationships and null-on-delete behavior that preserves audit trails. The vendor tracking feature provides complete supply chain traceability with foreign key relationships, restrictive delete behavior, and conditional form visibility. The report generation system preserves all active table filters, search terms, and date ranges when generating PDF and Excel exports, ensuring that reports accurately reflect the currently displayed data. The system enforces strict validation, supports complex workflows like production output with automatic material consumption and delivery shipping with automatic movement creation, and ensures data integrity through transactions and locking. The Filament integration offers intuitive forms, tables, and bulk actions with sophisticated repeater-based interfaces for multi-item entry, while feature tests confirm correctness across single and batch operations, including the new multi-item transaction functionality, batch editing capabilities, and report generation with filter preservation. With clear audit fields, indexed queries, enhanced user interfaces, vendor attribution capabilities, delivery traceability, comprehensive batch management features, multi-item transaction support, and advanced report generation with filter preservation, the system provides reliable tracking, reporting, and operational capabilities for all stock transactions throughout the complete supply chain.