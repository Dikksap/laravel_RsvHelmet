# Stock Movement Service

<cite>
**Referenced Files in This Document**   
- [StockMovementService.php](file://app/Services/StockMovementService.php)
- [InventoryMovement.php](file://app/Models/InventoryMovement.php)
- [InventoryBalance.php](file://app/Models/InventoryBalance.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [ItemComponent.php](file://app/Models/ItemComponent.php)
- [StockOpnameService.php](file://app/Services/StockOpnameService.php)
- [StockMovementTest.php](file://tests/Feature/StockMovementTest.php)
- [StockOpnameTest.php](file://tests/Feature/StockOpnameTest.php)
- [InventoryMovementResource.php](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php)
- [EditInventoryMovement.php](file://app/Filament/Resources/InventoryMovements/Pages/EditInventoryMovement.php)
- [CreateInventoryMovement.php](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php)
</cite>

## Update Summary
**Changes Made**   
- Added comprehensive documentation for the new `recordMany()` method supporting multi-item transactions
- Updated core components section to include bulk transaction capabilities with `aggregateItemQuantities()` and `ensureSufficientStock()` helper methods
- Enhanced detailed component analysis with new multi-item transaction workflow
- Added validation rules and error handling for bulk operations
- Updated dependency analysis to reflect multi-item transaction support
- Added comprehensive test coverage documentation for bulk transactions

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
This document explains the `StockMovementService` class, which is responsible for inventory movement calculations, validations, and consistency guarantees. It covers:
- Recording single and multiple stock movements atomically
- Validating available quantities across multiple items
- Handling production consumption, stock adjustments, and inter-warehouse transfers
- Managing production batch associations across inventory movements
- Transaction management and atomic operations for bulk operations
- Error handling and rollback behavior for multi-item transactions
- Performance considerations for bulk operations and concurrent access

The service is designed to keep physical stock balances consistent while maintaining an auditable history of every change through `InventoryMovement` records, with enhanced support for processing multiple items in a single transaction.

## Project Structure
The stock movement domain centers around a service layer that coordinates models and database transactions:
- `StockMovementService` orchestrates movement recording (single and bulk), transfer logic, production output, batch association management, and deletion with balance reversal.
- `InventoryMovement` represents each recorded change and provides type helpers for incoming/outgoing classification.
- `InventoryBalance` stores the current on-hand quantity per item and warehouse.
- `ProductionBatch` and `ItemComponent` support automatic material consumption during production output and batch association management.
- `StockOpnameService` integrates with stock adjustments and uses movement types for reconciliation.
- `CreateInventoryMovement` Filament page provides UI integration for multi-item transactions.

```mermaid
graph TB
subgraph "Service Layer"
SMS["StockMovementService"]
SOS["StockOpnameService"]
CIM["CreateInventoryMovement"]
end
subgraph "Domain Models"
IM["InventoryMovement"]
IB["InventoryBalance"]
PB["ProductionBatch"]
IC["ItemComponent"]
end
SMS --> IM
SMS --> IB
SMS --> PB
SMS --> IC
SOS --> IM
SOS --> IB
CIM --> SMS
```

**Diagram sources**
- [StockMovementService.php:18-581](file://app/Services/StockMovementService.php#L18-L581)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)
- [ItemComponent.php:19-85](file://app/Models/ItemComponent.php#L19-L85)
- [StockOpnameService.php:14-42](file://app/Services/StockOpnameService.php#L14-L42)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)

**Section sources**
- [StockMovementService.php:18-581](file://app/Services/StockMovementService.php#L18-L581)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)
- [ItemComponent.php:19-85](file://app/Models/ItemComponent.php#L19-L85)
- [StockOpnameService.php:14-42](file://app/Services/StockOpnameService.php#L14-L42)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)

## Core Components
- `StockMovementService`: Provides public methods for recording single movements, bulk multi-item transactions, producing finished goods with automatic material consumption, transferring stock between warehouses, bulk transfers, managing production batch associations, and deleting movements with balance reversal.
- `InventoryMovement`: Defines movement types (purchase in, production in, production out, other out, transfer in/out, adjustment in/out), helper methods for direction checks, signed quantity, and relationships to items, warehouses, batches, opnames, requests, parent movements, and creators.
- `InventoryBalance`: Stores per-item, per-warehouse on-hand quantities and minimum thresholds; used by the service to enforce non-negative balances.
- `ProductionBatch` and `ItemComponent`: Provide batch context and component recipes used by production output to calculate required materials and manage batch associations.
- `StockOpnameService`: Creates stock opname documents and posts adjustments that generate adjustment movements; it complements the movement service rather than replacing it.
- `CreateInventoryMovement`: Filament form handler that routes different transaction types to appropriate service methods, including multi-item transaction support.

Key responsibilities:
- Validate positive quantities and sufficient stock before applying deltas.
- Support both single and multi-item transactions within atomic database operations.
- Aggregate duplicate item rows and validate all items before committing changes.
- Ensure all changes are wrapped in database transactions.
- Maintain auditability via movement records and optional grouping identifiers.
- Support reversals when deleting movements or canceling transfers.
- Manage production batch associations without altering stock quantities or balances.

**Section sources**
- [StockMovementService.php:18-581](file://app/Services/StockMovementService.php#L18-L581)
- [InventoryMovement.php:33-190](file://app/Models/InventoryMovement.php#L33-L190)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:59-116](file://app/Models/ProductionBatch.php#L59-L116)
- [ItemComponent.php:36-85](file://app/Models/ItemComponent.php#L36-L85)
- [StockOpnameService.php:14-42](file://app/Services/StockOpnameService.php#L14-L42)
- [CreateInventoryMovement.php:22-70](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L22-L70)

## Architecture Overview
The service enforces a strict separation between business rules and persistence with enhanced multi-item transaction support:
- Input validation occurs early (positive quantity, warehouse constraints, item aggregation).
- Business rules check availability across all items before mutating state.
- Database transactions guarantee atomicity across related writes for both single and multi-item operations.
- Balance updates use row-level locking to prevent race conditions.
- Batch association updates are performed atomically without affecting stock quantities.
- Multi-item transactions aggregate quantities, validate all items, and roll back entirely if any item fails validation.

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant CIM as "CreateInventoryMovement"
participant SMS as "StockMovementService"
participant DB as "Database"
participant IM as "InventoryMovement"
participant IB as "InventoryBalance"
Caller->>CIM : submit form with items[]
CIM->>SMS : recordMany(attributes)
SMS->>SMS : aggregateItemQuantities()
SMS->>SMS : ensureSufficientStock()
SMS->>DB : begin transaction
loop For each aggregated item
SMS->>IM : create movement
SMS->>IB : lockForUpdate() + applyDelta(delta)
end
DB-->>SMS : commit
SMS-->>CIM : array of movements
CIM-->>Caller : success notification
```

**Diagram sources**
- [StockMovementService.php:73-127](file://app/Services/StockMovementService.php#L73-L127)
- [CreateInventoryMovement.php:59-64](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L59-L64)
- [InventoryMovement.php:161-179](file://app/Models/InventoryMovement.php#L161-L179)
- [InventoryBalance.php:28-35](file://app/Models/InventoryBalance.php#L28-L35)

## Detailed Component Analysis

### Single Movement Recording (`record`)
Purpose:
- Record one inventory movement and update the corresponding warehouse balance atomically.

Behavior:
- Validates that quantity is positive.
- Persists an `InventoryMovement` with allowed attributes.
- Computes signed delta: outgoing types subtract; incoming types add.
- Applies the delta to `InventoryBalance`, creating the row if missing.
- Throws validation errors for insufficient stock or invalid quantity.

Data consistency:
- All writes occur inside a single database transaction.
- Balance updates use `lockForUpdate()` to serialize concurrent modifications.

Error handling:
- Positive quantity validation.
- Insufficient stock validation when delta would make balance negative.

Common scenarios:
- Purchase receipt increases stock.
- Production consumption or other outbound reduces stock.

**Section sources**
- [StockMovementService.php:25-64](file://app/Services/StockMovementService.php#L25-L64)
- [StockMovementService.php:572-579](file://app/Services/StockMovementService.php#L572-L579)
- [InventoryMovement.php:161-179](file://app/Models/InventoryMovement.php#L161-L179)

### Multi-Item Transaction Recording (`recordMany`)
**Updated** - New method for processing multiple items in a single atomic transaction

Purpose:
- Record multiple inventory movements in a single transaction with shared attributes and automatic quantity aggregation.

Behavior:
- Validates that the transaction type supports multi-item recording (excludes transfers and delivery outputs).
- Aggregates quantities for duplicate items using `aggregateItemQuantities()`.
- Requires at least one valid item with positive quantity.
- Extracts shared attributes (type, warehouse_id, production_batch_id, vendor_id, etc.).
- For outgoing transactions, validates sufficient stock across all items using `ensureSufficientStock()`.
- Processes each aggregated item within a single database transaction.
- Supports automatic material consumption for production output when enabled.

Data consistency:
- Entire operation runs in a single database transaction.
- All items are validated before any changes are committed.
- If any item fails validation, the entire transaction rolls back.

Validation rules:
- Transaction type must support multi-item recording.
- Each item must have a valid ID and positive quantity.
- At least one valid item must be provided.
- Sufficient stock must be available for all outgoing items.

Common scenarios:
- Bulk purchase receipts from a single vendor.
- Multiple item withdrawals for production or other purposes.
- Consolidated stock adjustments for multiple SKUs.

```mermaid
flowchart TD
Start(["Start recordMany"]) --> ValidateType["Validate transaction type"]
ValidateType --> Aggregate["aggregateItemQuantities()"]
Aggregate --> AnyItems{"Any valid items?"}
AnyItems --> |No| ThrowNoItems["Throw ValidationException"]
AnyItems --> |Yes| CheckOutgoing{"Is outgoing type?"}
CheckOutgoing --> |Yes| EnsureStock["ensureSufficientStock()"]
CheckOutgoing --> |No| BeginTx["Begin transaction"]
EnsureStock --> Shortage{"Any shortage?"}
Shortage --> |Yes| ThrowShortage["Throw ValidationException"]
Shortage --> |No| BeginTx
BeginTx --> LoopItems["Loop aggregated items"]
LoopItems --> RecordEach["record() or recordProductionOutput()"]
RecordEach --> Commit["Commit transaction"]
Commit --> End(["Return array of movements"])
```

**Diagram sources**
- [StockMovementService.php:73-127](file://app/Services/StockMovementService.php#L73-L127)
- [StockMovementService.php:134-156](file://app/Services/StockMovementService.php#L134-L156)
- [StockMovementService.php:163-190](file://app/Services/StockMovementService.php#L163-L190)

**Section sources**
- [StockMovementService.php:73-127](file://app/Services/StockMovementService.php#L73-L127)
- [StockMovementService.php:134-156](file://app/Services/StockMovementService.php#L134-L156)
- [StockMovementService.php:163-190](file://app/Services/StockMovementService.php#L163-L190)
- [StockMovementTest.php:224-236](file://tests/Feature/StockMovementTest.php#L224-L236)
- [StockMovementTest.php:238-271](file://tests/Feature/StockMovementTest.php#L238-L271)

### Quantity Aggregation Helper (`aggregateItemQuantities`)
**New** - Private helper method for consolidating duplicate item entries

Purpose:
- Merge duplicate item rows into single aggregated quantities per item.

Behavior:
- Iterates through the provided item rows.
- Skips invalid rows (missing item ID or non-positive quantity).
- Throws validation exception for rows with item IDs but zero/negative quantities.
- Aggregates quantities for identical item IDs.
- Returns a map of item IDs to total quantities.

Validation rules:
- Each row must have either a valid item ID or be skipped.
- Rows with item IDs must have positive quantities.

Common scenarios:
- User enters the same item multiple times in a form.
- Import data contains duplicate entries for the same SKU.

**Section sources**
- [StockMovementService.php:134-156](file://app/Services/StockMovementService.php#L134-L156)

### Stock Availability Validation (`ensureSufficientStock`)
**New** - Private helper method for validating stock availability across multiple items

Purpose:
- Verify that sufficient stock exists for all items before processing outgoing transactions.

Behavior:
- Skips validation if no warehouse ID is provided.
- Retrieves item codes for better error messages.
- Checks on-hand quantity for each item against requested quantity.
- Collects shortage information with formatted numbers and item codes.
- Throws validation exception with detailed shortage information if any item lacks sufficient stock.

Validation rules:
- Warehouse ID must be provided for meaningful validation.
- Each item must have sufficient on-hand quantity.

Common scenarios:
- Bulk withdrawal of multiple items from a warehouse.
- Production output requiring multiple raw materials.

**Section sources**
- [StockMovementService.php:163-190](file://app/Services/StockMovementService.php#L163-L190)

### Production Output with Automatic Material Consumption (`recordProductionOutput`)
Purpose:
- Record finished goods output and automatically consume required materials from the batch's material warehouse.

Behavior:
- Loads the product item with its active components and the production batch.
- If no item or batch is provided, falls back to simple recording.
- Calculates required material quantities based on component ratios and output quantity.
- Pre-validates material availability; throws validation error if any component is short.
- Records the output movement and then records child consumption movements linked by `parent_movement_id`.
- Uses the batch's material warehouse when available; otherwise uses the provided warehouse.

Data consistency:
- Entire operation runs in a transaction.
- Child consumption movements reference the parent output movement for traceability.

Validation rules:
- Quantity must be positive.
- Each required material must have sufficient on-hand quantity.

Common scenario:
- Producing a batch of finished goods consumes raw materials proportionally.

```mermaid
flowchart TD
Start(["Start recordProductionOutput"]) --> LoadItem["Load item with components<br/>and production batch"]
LoadItem --> HasContext{"Has item and batch?"}
HasContext --> |No| Fallback["Fallback to record(attributes)"]
HasContext --> |Yes| Calculate["Calculate required materials<br/>by component ratio"]
Calculate --> CheckAvailability["Check on-hand for each material"]
CheckAvailability --> Shortage{"Any shortage?"}
Shortage --> |Yes| ThrowShortage["Throw ValidationException"]
Shortage --> |No| BeginTx["Begin transaction"]
BeginTx --> RecordOutput["Record output movement"]
RecordOutput --> ConsumeMaterials["Record child consumption movements"]
ConsumeMaterials --> Commit["Commit transaction"]
Commit --> End(["Return output movement"])
```

**Diagram sources**
- [StockMovementService.php:198-269](file://app/Services/StockMovementService.php#L198-L269)
- [ProductionBatch.php:59-82](file://app/Models/ProductionBatch.php#L59-L82)
- [ItemComponent.php:36-44](file://app/Models/ItemComponent.php#L36-L44)

**Section sources**
- [StockMovementService.php:198-269](file://app/Services/StockMovementService.php#L198-L269)
- [StockMovementTest.php:450-493](file://tests/Feature/StockMovementTest.php#L450-L493)
- [StockMovementTest.php:518-540](file://tests/Feature/StockMovementTest.php#L518-L540)

### Inter-Warehouse Transfer (`transfer`)
Purpose:
- Move stock from an origin warehouse to a destination warehouse, creating paired inbound and outbound movements.

Behavior:
- Validates both warehouses exist and are different.
- Generates a UUID-based `transfer_group_id` to link the two movements.
- Creates an outbound movement at the origin and applies a negative delta.
- Creates an inbound movement at the destination and applies a positive delta.
- Returns both movement records.

Data consistency:
- Both movements and balance updates are within a single transaction.
- Group identifier enables coordinated deletion or reporting.

Validation rules:
- Origin and destination must be present and distinct.

Common scenario:
- Moving finished goods from a production warehouse to a distribution warehouse.

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant SMS as "StockMovementService"
participant DB as "Database"
participant IM as "InventoryMovement"
participant IB as "InventoryBalance"
Caller->>SMS : transfer(attributes)
SMS->>SMS : validate warehouses
SMS->>DB : begin transaction
SMS->>IM : create transfer_out at origin
SMS->>IB : applyDelta(-quantity)
SMS->>IM : create transfer_in at destination
SMS->>IB : applyDelta(+quantity)
DB-->>SMS : commit
SMS-->>Caller : [outbound, inbound]
```

**Diagram sources**
- [StockMovementService.php:277-331](file://app/Services/StockMovementService.php#L277-L331)

**Section sources**
- [StockMovementService.php:277-331](file://app/Services/StockMovementService.php#L277-L331)
- [StockMovementTest.php:88-113](file://tests/Feature/StockMovementTest.php#L88-L113)

### Bulk Transfers (`transferMany`)
Purpose:
- Transfer multiple items from one origin warehouse to one destination warehouse in a single operation.

Behavior:
- Validates warehouses and aggregates requested quantities per item.
- Skips invalid lines (missing item ID or non-positive quantity).
- Requires at least one valid line.
- Pre-validates on-hand availability for all requested items.
- Executes all transfers in a single transaction using the shared `transfer` method.

Validation rules:
- At least one item with positive quantity must be provided.
- All requested items must have sufficient stock.

Common scenario:
- Consolidating multiple SKUs into another warehouse for fulfillment.

```mermaid
flowchart TD
Start(["Start transferMany"]) --> ValidateWarehouses["Validate origin and destination"]
ValidateWarehouses --> Aggregate["Aggregate quantities per item"]
Aggregate --> AnyItems{"Any valid items?"}
AnyItems --> |No| ThrowNoItems["Throw ValidationException"]
AnyItems --> |Yes| CheckAvailability["Check on-hand for each item"]
CheckAvailability --> Shortage{"Any shortage?"}
Shortage --> |Yes| ThrowShortage["Throw ValidationException"]
Shortage --> |No| BeginTx["Begin transaction"]
BeginTx --> LoopTransfers["Loop items and call transfer()"]
LoopTransfers --> Commit["Commit transaction"]
Commit --> End(["Return array of movement pairs"])
```

**Diagram sources**
- [StockMovementService.php:339-421](file://app/Services/StockMovementService.php#L339-L421)

**Section sources**
- [StockMovementService.php:339-421](file://app/Services/StockMovementService.php#L339-L421)

### Production Batch Association Management (`updateBatch`)
Purpose:
- Update the production batch association for selected inventory movements without changing quantities or stock balances.

Behavior:
- Accepts an array of movement IDs and an optional production batch ID.
- Filters and deduplicates movement IDs to ensure data integrity.
- Validates the target production batch exists if provided.
- Prevents assignment of cancelled batches when movements are already associated with different batches.
- Performs a bulk update of the `production_batch_id` field for all selected movements.
- Returns the count of affected movements.

Data consistency:
- Uses direct database update for performance efficiency.
- No stock balance modifications are performed.
- Validation ensures referential integrity with production batches.

Validation rules:
- Movement IDs must be valid and unique.
- Target production batch must exist if specified.
- Cancelled batches cannot be assigned to movements already associated with different batches.

Common scenarios:
- Correcting batch assignments after initial movement creation.
- Reorganizing movements under different production batches.
- Bulk reassignment of movements to correct production batches.

```mermaid
flowchart TD
Start(["Start updateBatch"]) --> FilterIDs["Filter and deduplicate movement IDs"]
FilterIDs --> AnyIDs{"Any valid IDs?"}
AnyIDs --> |No| ReturnZero["Return 0"]
AnyIDs --> |Yes| ValidateBatch["Validate target batch if provided"]
ValidateBatch --> CheckCancelled{"Batch cancelled<br/>with mixed associations?"}
CheckCancelled --> |Yes| ThrowError["Throw ValidationException"]
CheckCancelled --> |No| BulkUpdate["Bulk update production_batch_id"]
BulkUpdate --> ReturnCount["Return affected count"]
```

**Diagram sources**
- [StockMovementService.php:460-487](file://app/Services/StockMovementService.php#L460-L487)
- [StockMovementService.php:494-502](file://app/Services/StockMovementService.php#L494-L502)

**Section sources**
- [StockMovementService.php:460-487](file://app/Services/StockMovementService.php#L460-L487)
- [StockMovementService.php:494-502](file://app/Services/StockMovementService.php#L494-L502)
- [InventoryMovementResource.php:472-492](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L472-L492)
- [EditInventoryMovement.php:66-75](file://app/Filament/Resources/InventoryMovements/Pages/EditInventoryMovement.php#L66-L75)

### Deletion and Reversal (`delete`, `reverse`)
Purpose:
- Delete a movement and reverse its effect on balances. For transfers, delete both paired movements.

Behavior:
- Finds all movements belonging to the same transfer group if applicable.
- Finds child movements linked by `parent_movement_id`.
- Reverses each child movement's balance effect before deleting it.
- Reverses the main movement(s) and deletes them.
- Enforces a safety check: reversing an incoming movement requires enough on-hand stock to avoid negative balances.

Data consistency:
- All deletions and reversals occur within a single transaction.

Validation rules:
- Cannot reverse an incoming movement if doing so would reduce stock below zero.

Common scenario:
- Canceling a transfer or undoing a mistakenly posted receipt.

```mermaid
flowchart TD
Start(["Delete movement"]) --> FindGroup["Find transfer group movements"]
FindGroup --> FindChildren["Find child movements"]
FindChildren --> ReverseChildren["Reverse and delete children"]
ReverseChildren --> ReverseMain["Reverse and delete main movements"]
ReverseMain --> End(["Done"])
```

**Diagram sources**
- [StockMovementService.php:427-452](file://app/Services/StockMovementService.php#L427-L452)

**Section sources**
- [StockMovementService.php:427-452](file://app/Services/StockMovementService.php#L427-L452)
- [StockMovementTest.php:115-157](file://tests/Feature/StockMovementTest.php#L115-L157)

### Stock Adjustment via Stock Opname
Purpose:
- Adjust physical stock to match counted quantities during stock opname processes.

Integration:
- `StockOpnameService` creates opname documents and lines, then posts adjustments.
- Posting generates adjustment movements (`adjustment_in` or `adjustment_out`) and updates balances accordingly.
- Movements are linked to the opname via `stock_opname_id`.

Validation rules:
- At least one counted line is required to post.
- Adjustments reconcile against current stock, not only the snapshot taken when the opname was created.

Common scenario:
- Month-end stocktaking where physical counts differ from system balances.

**Section sources**
- [StockOpnameService.php:14-42](file://app/Services/StockOpnameService.php#L14-L42)
- [StockOpnameTest.php:92-122](file://tests/Feature/StockOpnameTest.php#L92-L122)
- [StockOpnameTest.php:124-180](file://tests/Feature/StockOpnameTest.php#L124-L180)
- [StockOpnameTest.php:182-215](file://tests/Feature/StockOpnameTest.php#L182-L215)

## Dependency Analysis
The service depends on several models and utilities:
- `InventoryMovement` for movement creation and type classification.
- `InventoryBalance` for reading and updating on-hand quantities.
- `ProductionBatch` and `ItemComponent` for production output material calculation and batch association management.
- Laravel's `DB::transaction` for atomicity.
- `ValidationException` for structured validation errors.
- `CreateInventoryMovement` for UI integration and routing to appropriate service methods.

```mermaid
classDiagram
class StockMovementService {
+record(attributes)
+recordMany(attributes)
+recordProductionOutput(attributes)
+transfer(attributes)
+transferMany(attributes)
+updateBatch(movementIds, productionBatchId)
+delete(movement)
-onHand(itemId, warehouseId)
-applyDelta(itemId, warehouseId, delta)
-ensurePositiveQuantity(quantity)
-aggregateItemQuantities(rows)
-ensureSufficientStock(quantities, warehouseId)
-hasMovementsOutsideBatch(movementIds, productionBatchId)
}
class InventoryMovement {
+TYPE_IN_PURCHASE
+TYPE_IN_PRODUCTION
+TYPE_OUT_PRODUCTION
+TYPE_OUT_OTHER
+TYPE_TRANSFER_IN
+TYPE_TRANSFER_OUT
+TYPE_ADJUSTMENT_IN
+TYPE_ADJUSTMENT_OUT
+isOutgoingType(type)
+isIncoming()
}
class InventoryBalance {
+quantity_on_hand
+minimum_quantity
}
class ProductionBatch {
+material_warehouse_id
+output_warehouse_id
+STATUS_CANCELLED
}
class ItemComponent {
+component_item_id
+quantity
+is_active
}
class CreateInventoryMovement {
+handleRecordCreation(data)
+getCreatedNotificationTitle()
}
StockMovementService --> InventoryMovement : "creates/updates"
StockMovementService --> InventoryBalance : "updates"
StockMovementService --> ProductionBatch : "reads/validates"
StockMovementService --> ItemComponent : "reads"
CreateInventoryMovement --> StockMovementService : "calls"
```

**Diagram sources**
- [StockMovementService.php:18-581](file://app/Services/StockMovementService.php#L18-L581)
- [InventoryMovement.php:33-190](file://app/Models/InventoryMovement.php#L33-L190)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)
- [ItemComponent.php:19-85](file://app/Models/ItemComponent.php#L19-L85)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)

**Section sources**
- [StockMovementService.php:18-581](file://app/Services/StockMovementService.php#L18-L581)
- [InventoryMovement.php:33-190](file://app/Models/InventoryMovement.php#L33-L190)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)
- [ItemComponent.php:19-85](file://app/Models/ItemComponent.php#L19-L85)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)

## Performance Considerations
- Batched queries: The service avoids N+1 issues by loading related data efficiently (e.g., eager loading components).
- Row-level locking: `lockForUpdate()` serializes concurrent balance updates for the same item-warehouse pair, preventing race conditions.
- Transaction boundaries: All multi-step operations are wrapped in transactions to minimize lock duration and ensure atomicity.
- Bulk operations: `recordMany()` and `transferMany()` aggregate quantities and perform single transaction loops over items, reducing overhead compared to many independent calls.
- Duplicate item handling: `aggregateItemQuantities()` consolidates duplicate entries to minimize database operations.
- Batch association updates: `updateBatch` uses direct database updates for efficient bulk operations without affecting stock balances.
- Decimal precision: Quantities are cast to decimal with three decimal places to maintain precision across calculations and storage.
- Early validation: Multi-item transactions validate all items before committing any changes, preventing partial updates.

Recommendations:
- Prefer `recordMany()` for recording multiple items to reduce transaction overhead.
- Use `transferMany()` for moving multiple SKUs to reduce transaction overhead.
- Use `updateBatch()` for bulk batch association changes instead of individual movement updates.
- Leverage quantity aggregation to handle duplicate item entries efficiently.
- Avoid mixing high-frequency reads and writes on the same item-warehouse pair without proper locking.
- Use background jobs for very large reconciliations or mass adjustments to keep request latency low.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common errors and their causes:
- Positive quantity validation failure: Occurs when quantity is zero or negative.
- Insufficient stock validation failure: Occurs when an outgoing movement would make the balance negative.
- Warehouse validation failure: Occurs when origin and destination are missing or identical in transfers.
- No items provided: Occurs in bulk transfers when no valid item lines are supplied.
- Multi-item transaction type restriction: Occurs when trying to use unsupported transaction types with `recordMany()`.
- Invalid item rows: Occurs when item rows have IDs but zero/negative quantities.
- Deletion blocked: Occurs when attempting to reverse an incoming movement that has already been consumed beyond available stock.
- Batch assignment failed: Occurs when trying to assign a cancelled batch to movements already associated with different batches.
- Invalid batch ID: Occurs when the specified production batch does not exist.

Resolution steps:
- Verify input quantities and ensure they are positive.
- Check current on-hand balances before posting outgoing movements.
- Ensure origin and destination warehouses are correctly set and distinct.
- Confirm at least one valid item line exists for bulk transfers.
- Use supported transaction types with `recordMany()` (not transfers or delivery outputs).
- Ensure each item row has both a valid ID and positive quantity.
- Review downstream consumption or subsequent movements that may have reduced stock before attempting reversal.
- Verify the target production batch exists and is not cancelled when assigning batch associations.
- Check for existing batch associations before attempting to assign different batches.

Operational tips:
- Use movement references and notes to trace the source of changes.
- Leverage transfer groups to coordinate deletion of paired movements.
- Inspect child movements under production outputs to understand material consumption.
- Use batch association updates for correcting organizational structure without affecting stock data.
- Utilize multi-item transactions for improved performance when processing multiple SKUs.
- Monitor validation error messages for detailed shortage information in bulk operations.

**Section sources**
- [StockMovementService.php:25-64](file://app/Services/StockMovementService.php#L25-L64)
- [StockMovementService.php:73-127](file://app/Services/StockMovementService.php#L73-L127)
- [StockMovementService.php:134-156](file://app/Services/StockMovementService.php#L134-L156)
- [StockMovementService.php:163-190](file://app/Services/StockMovementService.php#L163-L190)
- [StockMovementService.php:277-331](file://app/Services/StockMovementService.php#L277-L331)
- [StockMovementService.php:339-421](file://app/Services/StockMovementService.php#L339-L421)
- [StockMovementService.php:427-452](file://app/Services/StockMovementService.php#L427-L452)
- [StockMovementService.php:460-487](file://app/Services/StockMovementService.php#L460-L487)
- [StockMovementTest.php:66-80](file://tests/Feature/StockMovementTest.php#L66-L80)
- [StockMovementTest.php:224-271](file://tests/Feature/StockMovementTest.php#L224-L271)
- [StockMovementTest.php:345-394](file://tests/Feature/StockMovementTest.php#L345-L394)

## Conclusion
`StockMovementService` provides robust, transactional inventory movement handling with clear validation rules and strong consistency guarantees. It supports:
- Simple movement recording with automatic balance updates
- Multi-item transaction recording with quantity aggregation and atomic validation
- Production output with automatic material consumption
- Inter-warehouse transfers with paired movements and grouping
- Bulk transfers for efficiency
- Production batch association management without affecting stock quantities
- Safe deletion and reversal with protection against negative balances

The enhanced multi-item transaction support significantly improves performance and user experience by allowing bulk operations within single atomic transactions, with comprehensive validation and error handling. Together with `InventoryMovement`, `InventoryBalance`, `ProductionBatch`, `ItemComponent`, `StockOpnameService`, and `CreateInventoryMovement`, the system ensures accurate, auditable, and reliable stock management across diverse operational scenarios.

[No sources needed since this section summarizes without analyzing specific files]