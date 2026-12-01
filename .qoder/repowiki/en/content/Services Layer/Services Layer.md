# Services Layer

<cite>
**Referenced Files in This Document**
- [BomExplosionService.php](file://app/Services/BomExplosionService.php)
- [StockMovementService.php](file://app/Services/StockMovementService.php)
- [BatchProgressService.php](file://app/Services/BatchProgressService.php)
- [ExternalBarangSyncService.php](file://app/Services/ExternalBarangSyncService.php)
- [DeliveryService.php](file://app/Services/DeliveryService.php)
- [StockOpnameService.php](file://app/Services/StockOpnameService.php)
- [ExternalBarangApiService.php](file://app/Services/ExternalBarangApiService.php)
- [Item.php](file://app/Models/Item.php)
- [ItemComponent.php](file://app/Models/ItemComponent.php)
- [InventoryBalance.php](file://app/Models/InventoryBalance.php)
- [InventoryMovement.php](file://app/Models/InventoryMovement.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [Warehouse.php](file://app/Models/Warehouse.php)
- [ExternalItemMapping.php](file://app/Models/ExternalItemMapping.php)
- [ExternalSyncedBarang.php](file://app/Models/ExternalSyncedBarang.php)
- [Delivery.php](file://app/Models/Delivery.php)
- [StockOpname.php](file://app/Models/StockOpname.php)
</cite>

## Update Summary
**Changes Made**
- Added new DeliveryService section documenting delivery management with production batch validation
- Added new StockOpnameService section documenting stock counting operations with production batch support
- Updated architecture diagrams to include new services
- Enhanced dependency analysis to show production batch relationships
- Added new sections for delivery and stock opname workflows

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
This document explains the services layer architecture for inventory, production, deliveries, stock counting, and external synchronization. It focuses on six core service classes:

- BomExplosionService: calculates raw material requirements from a production batch by exploding active BOM components.
- StockMovementService: records stock movements, transfers, production outputs, and updates inventory balances safely with transactions.
- BatchProgressService: computes production progress summaries, running batches, status counts, and recent completed batches.
- ExternalBarangSyncService: synchronizes finished goods from an external API into local inventory using mappings and idempotency.
- DeliveryService: manages delivery documents with production batch validation, stock shipping, and cancellation workflows.
- StockOpnameService: handles physical stock counting operations with production batch tracking and adjustment processing.

The services collaborate through shared models and composition patterns. Transaction boundaries, validation, error handling, and performance techniques are documented to help developers understand how to use and extend these services safely.

## Project Structure
The services live under app/Services and operate over domain models under app/Models. The main relationships are:

- BomExplosionService reads ProductionBatch, Item, ItemComponent, and InventoryBalance to compute required raw materials.
- StockMovementService writes InventoryMovement and updates InventoryBalance.
- BatchProgressService reads ProductionBatch and InventoryMovement to calculate progress metrics.
- ExternalBarangSyncService composes ExternalBarangApiService and StockMovementService, and persists ExternalSyncedBarang and ExternalItemMapping references.
- DeliveryService manages delivery documents with production batch validation and coordinates stock shipping through StockMovementService.
- StockOpnameService handles stock counting operations with production batch tracking and creates adjustment movements via StockMovementService.

```mermaid
graph TB
subgraph "Services"
BOM["BomExplosionService"]
STOCK["StockMovementService"]
BATCH["BatchProgressService"]
SYNC["ExternalBarangSyncService"]
DELIVERY["DeliveryService"]
OPNAME["StockOpnameService"]
API["ExternalBarangApiService"]
end
subgraph "Models"
ITEM["Item"]
IC["ItemComponent"]
IB["InventoryBalance"]
IM["InventoryMovement"]
PB["ProductionBatch"]
WH["Warehouse"]
EIM["ExternalItemMapping"]
ESB["ExternalSyncedBarang"]
DEL["Delivery"]
SOP["StockOpname"]
end
BOM --> PB
BOM --> ITEM
BOM --> IC
BOM --> IB
STOCK --> IM
STOCK --> IB
STOCK --> ITEM
STOCK --> PB
BATCH --> PB
BATCH --> IM
SYNC --> API
SYNC --> STOCK
SYNC --> EIM
SYNC --> ESB
SYNC --> WH
DELIVERY --> DEL
DELIVERY --> PB
DELIVERY --> STOCK
OPNAME --> SOP
OPNAME --> PB
OPNAME --> STOCK
```

**Diagram sources**
- [BomExplosionService.php:11-107](file://app/Services/BomExplosionService.php#L11-L107)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)
- [ExternalBarangApiService.php:10-187](file://app/Services/ExternalBarangApiService.php#L10-L187)
- [Item.php:41-172](file://app/Models/Item.php#L41-L172)
- [ItemComponent.php:19-85](file://app/Models/ItemComponent.php#L19-L85)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)
- [Warehouse.php:12-36](file://app/Models/Warehouse.php#L12-L36)
- [ExternalItemMapping.php:23-48](file://app/Models/ExternalItemMapping.php#L23-L48)
- [ExternalSyncedBarang.php:23-61](file://app/Models/ExternalSyncedBarang.php#L23-L61)
- [Delivery.php:12-125](file://app/Models/Delivery.php#L12-L125)
- [StockOpname.php:12-113](file://app/Models/StockOpname.php#L12-L113)

**Section sources**
- [BomExplosionService.php:11-107](file://app/Services/BomExplosionService.php#L11-L107)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)

## Core Components
This section summarizes each service's responsibilities, key methods, parameters, return values, and business logic.

### BomExplosionService
Responsibilities:
- Explode active BOM components recursively for items in a production batch.
- Aggregate total required quantities per component item.
- Compare required quantities against current stock to compute shortages.

Key method:
- rawMaterials(ProductionBatch $batch): Collection<int, array{item: Item, quantity_required: float, stock_on_hand: float, shortage_quantity: float}>
  - Parameters:
    - batch: A production batch whose planned items will be exploded.
  - Returns:
    - A collection of rows containing the item, required quantity, current stock on hand (optionally filtered by the batch's material warehouse), and shortage quantity.
  - Business logic:
    - Loads batch items and their related item data.
    - Loads all active ItemComponent relations grouped by parent_item_id.
    - For each batch item, recursively explodes child components while preventing cycles via a path tracker.
    - Aggregates total required quantities per component item.
    - Queries InventoryBalance for aggregated stock on hand, optionally scoped to the batch's material_warehouse_id.
    - Computes shortage as max(required - on_hand, 0).
    - Sorts results by item_code.

Complexity notes:
- Component explosion is proportional to the number of active components reachable from batch items.
- Stock queries are batched by item IDs to reduce N+1 lookups.

Usage example:
- Call rawMaterials(batch) from a BOM builder page or report to show required raw materials and shortages.

**Section sources**
- [BomExplosionService.php:11-107](file://app/Services/BomExplosionService.php#L11-L107)
- [ItemComponent.php:19-85](file://app/Models/ItemComponent.php#L19-L85)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)

### StockMovementService
Responsibilities:
- Record single stock movements and update inventory balances atomically.
- Record production output with automatic material consumption based on active BOM components.
- Transfer stock between warehouses with paired outgoing and incoming movements.
- Delete movements with safe reversal and dependency handling.

Key methods:
- record(array $attributes): InventoryMovement
  - Parameters:
    - attributes: type, item_id, warehouse_id, optional production_batch_id, stock_opname_id, item_request_id, transfer_group_id, parent_movement_id, occurred_at, reference, note, created_by.
  - Returns:
    - Created InventoryMovement.
  - Business logic:
    - Validates positive quantity.
    - Creates movement inside a database transaction.
    - Applies signed delta to InventoryBalance using lockForUpdate to prevent race conditions.

- recordProductionOutput(array $attributes): InventoryMovement
  - Parameters:
    - attributes: includes item_id, production_batch_id, warehouse_id, quantity, plus common fields.
  - Returns:
    - Created InventoryMovement representing production output.
  - Business logic:
    - If both item and batch exist and item has active components, it checks available stock in the batch's material warehouse.
    - Throws ValidationException if any component is short.
    - Records the output movement and then records outgoing movements for each component, linked via parent_movement_id.

- transfer(array $attributes): array{0: InventoryMovement, 1: InventoryMovement}
  - Parameters:
    - attributes: item_id, warehouse_id (origin), destination_warehouse_id, quantity, plus common fields.
  - Returns:
    - Array of two movements: origin out and destination in.
  - Business logic:
    - Validates that origin and destination differ and are present.
    - Creates paired movements within a transaction and applies deltas.

- transferMany(array $attributes): array<int, array{0: InventoryMovement, 1: InventoryMovement}>
  - Parameters:
    - attributes: warehouse_id, destination_warehouse_id, items array of {item_id, quantity}, plus common fields.
  - Returns:
    - Array of paired movements for each valid item.
  - Business logic:
    - Aggregates quantities per item.
    - Validates availability across all items before committing.
    - Delegates to transfer() for each item inside a transaction.

- delete(InventoryMovement $movement): void
  - Parameters:
    - movement: Movement to reverse and remove.
  - Business logic:
    - If part of a transfer group, reverses and deletes all paired movements.
    - Reverses child movements first, then parent movements.
    - Validates that reversing incoming movements does not cause negative stock.

Helper methods:
- onHand(string $itemId, int|string|null $warehouseId): float
  - Returns current stock on hand for an item and warehouse; returns 0 when no warehouse is provided.
- applyDelta(string $itemId, int|string $warehouseId, float $delta): void
  - Atomically updates InventoryBalance with lockForUpdate and prevents negative stock.
- ensurePositiveQuantity(float $quantity): void
  - Throws ValidationException if quantity is not positive.

Error handling:
- Uses ValidationException for business rule violations such as insufficient stock, invalid warehouse pairs, and non-positive quantities.
- Uses DB::transaction to ensure consistency across multiple writes.

Performance considerations:
- Uses lockForUpdate on balance rows to avoid race conditions.
- Pre-validates shortages before committing large operations like transferMany.

Usage examples:
- Use record() for manual stock adjustments.
- Use recordProductionOutput() when finalizing production output with automatic material consumption.
- Use transfer() or transferMany() for moving stock between warehouses.
- Use delete() to undo movements safely.

**Section sources**
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)

### BatchProgressService
Responsibilities:
- Provide summary metrics for running production batches.
- List recent running batches with progress percentages.
- Count batches by status.
- List recently completed batches with planned vs actual output.

Key methods:
- summary(): array{running_batches: int, planned_quantity: float, actual_quantity: float, progress_percentage: float, completed_this_month: int}
  - Computes totals for running batches and counts completed batches within the current month.

- runningBatches(int $limit = 8): array<int, array{batch_code: string, planned_quantity: float, actual_quantity: float, progress_percentage: float}>
  - Returns up to limit running batches ordered by started_at and id.

- statusCounts(): array<string, int>
  - Returns counts for each status option defined in ProductionBatch.

- recentCompleted(int $limit = 8): array<int, array{batch_code: string, finished_at: ?string, planned_quantity: float, actual_quantity: float, progress_percentage: float}>
  - Returns recently completed batches with planned and actual output computed via Eloquent sums.

- static percentage(float $plannedQuantity, float $actualQuantity): float
  - Calculates progress percentage safely when planned quantity is zero.

Business logic:
- Uses withSum to efficiently aggregate planned_quantity from ProductionBatchItem and actual_output from InventoryMovement where type equals TYPE_IN_PRODUCTION.
- Formats batch progress consistently across methods.

Usage examples:
- Use summary() for dashboard widgets.
- Use runningBatches() for a quick view of ongoing work.
- Use statusCounts() for charts showing distribution of batch statuses.
- Use recentCompleted() for reporting recent completions.

**Section sources**
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)

### ExternalBarangSyncService
Responsibilities:
- Synchronize finished goods from an external API into local inventory.
- Map external variants to internal items using ExternalItemMapping.
- Ensure idempotent sync by skipping already synced kode_barang entries.
- Persist ExternalSyncedBarang records and create corresponding inventory movements.

Key method:
- sync(Warehouse $warehouse, array $options = []): array{success: bool, warehouse_id: int, warehouse_name: string, synced_count: int, skipped_register_count: int, skipped_duplicate_count: int, unmapped_count: int, unmapped_variants: array<int, array<string, mixed>>, total_processed: int, dry_run: bool, message: string}
  - Parameters:
    - warehouse: Destination warehouse for incoming stock.
    - options: excluded_statuses, limit, page, all_pages, dry_run, user_id, status, variant_id.
  - Returns:
    - A detailed result object including counts, unmapped variants, and a human-readable message.

Business logic:
- Loads active ExternalItemMapping records keyed by external_variant_id.
- Paginates external barang list via ExternalBarangApiService.getBarangList().
- Skips units with excluded statuses (default REGISTER).
- Skips duplicates by checking ExternalSyncedBarang.kode_barang uniqueness.
- Tracks unmapped variants and collects metadata for them.
- In non-dry-run mode, creates an inventory movement and a synced record inside a per-unit transaction.
- Catches exceptions per unit and logs errors without aborting the entire sync.
- Resolves occurrence date from external fields with fallback to now().

Integration points:
- Composes ExternalBarangApiService for remote data access.
- Delegates stock creation to StockMovementService.record().
- Persists ExternalSyncedBarang and uses Warehouse for target location.

Usage examples:
- Run sync(warehouse, ['dry_run' => true]) to preview what would be synced.
- Run sync(warehouse, ['all_pages' => true, 'excluded_statuses' => ['REGISTER', 'CANCELLED']]) to process multiple pages and filter statuses.

**Section sources**
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [ExternalBarangApiService.php:10-187](file://app/Services/ExternalBarangApiService.php#L10-L187)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [ExternalItemMapping.php:23-48](file://app/Models/ExternalItemMapping.php#L23-L48)
- [ExternalSyncedBarang.php:23-61](file://app/Models/ExternalSyncedBarang.php#L23-L61)
- [Warehouse.php:12-36](file://app/Models/Warehouse.php#L12-L36)

### DeliveryService
Responsibilities:
- Create delivery documents with production batch validation and draft status management.
- Ship deliveries by validating stock availability and creating outbound inventory movements.
- Update production batch associations for draft deliveries only.
- Cancel deliveries with automatic stock reversal for shipped items.

Key methods:
- create(array $attributes): Delivery
  - Parameters:
    - attributes: warehouse_id, production_batch_id (validated), recipient_name, delivery_date, note.
  - Returns:
    - Created Delivery document in draft status.
  - Business logic:
    - Validates production batch using ProductionBatch::validateSelectable().
    - Sets default delivery date to today if not provided.
    - Creates delivery with draft status and tracks creator.

- ship(Delivery $delivery): Delivery
  - Parameters:
    - delivery: Delivery document to ship.
  - Returns:
    - Updated Delivery document with shipped status.
  - Business logic:
    - Locks delivery and validates draft status.
    - Validates all line quantities are positive.
    - Checks stock availability for all items in the delivery.
    - Creates outbound inventory movements for each line with production_batch_id inheritance.
    - Updates delivery status to shipped with timestamp and shipper tracking.

- updateBatch(Delivery $delivery, ?string $productionBatchId): Delivery
  - Parameters:
    - delivery: Delivery document to update.
    - productionBatchId: New production batch ID (validated).
  - Returns:
    - Updated Delivery document.
  - Business logic:
    - Validates delivery is still in draft status.
    - Uses ProductionBatch::validateSelectable() for batch validation.
    - Updates production batch association within a transaction.

- cancel(Delivery $delivery): Delivery
  - Parameters:
    - delivery: Delivery document to cancel.
  - Returns:
    - Updated Delivery document with cancelled status.
  - Business logic:
    - Validates delivery can be cancelled (draft or shipped status).
    - For shipped deliveries, reverses all associated inventory movements.
    - Updates delivery status to cancelled with timestamp and canceller tracking.

Transaction handling:
- All methods use DB::transaction() to ensure atomicity.
- Uses lockForUpdate() for concurrent access safety.
- Validates business rules before committing changes.

Error handling:
- Uses ValidationException for business rule violations such as insufficient stock, invalid status transitions, and non-positive quantities.
- Provides descriptive error messages for user feedback.

Usage examples:
- Use create() to initiate a new delivery document.
- Use ship() to finalize delivery and deduct stock.
- Use updateBatch() to change production batch association during drafting.
- Use cancel() to reverse delivery operations.

**Section sources**
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [Delivery.php:12-125](file://app/Models/Delivery.php#L12-L125)
- [ProductionBatch.php:94-115](file://app/Models/ProductionBatch.php#L94-L115)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)

### StockOpnameService
Responsibilities:
- Create stock counting documents with snapshot of system quantities and production batch tracking.
- Post physical count adjustments and update inventory balances accordingly.
- Update production batch associations for draft stock opnames only.
- Cancel stock opname documents that haven't been posted.

Key methods:
- create(Warehouse $warehouse, array $attributes = []): StockOpname
  - Parameters:
    - warehouse: Warehouse to perform stock counting.
    - attributes: production_batch_id (validated), note.
  - Returns:
    - Created StockOpname document with system quantity snapshots.
  - Business logic:
    - Validates production batch using ProductionBatch::validateSelectable().
    - Creates stock opname with draft status.
    - Generates unique code for the stock opname.
    - Creates stock opname lines for all stockable items with system quantities as baseline.

- post(StockOpname $opname): StockOpname
  - Parameters:
    - opname: Stock opname document to post.
  - Returns:
    - Updated StockOpname document with completed status.
  - Business logic:
    - Validates opname is in draft status.
    - Requires at least one physical quantity to be entered.
    - Creates adjustment movements for items with differences between physical and system quantities.
    - Updates inventory balances and last_counted_at timestamps.
    - Sets opname status to completed with completion tracking.

- updateBatch(StockOpname $opname, ?string $productionBatchId): StockOpname
  - Parameters:
    - opname: Stock opname document to update.
    - productionBatchId: New production batch ID (validated).
  - Returns:
    - Updated StockOpname document.
  - Business logic:
    - Validates opname is still in draft status.
    - Uses ProductionBatch::validateSelectable() for batch validation.
    - Updates production batch association within a transaction.

- cancel(StockOpname $opname): StockOpname
  - Parameters:
    - opname: Stock opname document to cancel.
  - Returns:
    - Updated StockOpname document with cancelled status.
  - Business logic:
    - Validates opname is in draft status.
    - Updates status to cancelled.

Transaction handling:
- All methods use DB::transaction() to ensure atomicity.
- Uses lockForUpdate() for concurrent access safety.
- Processes stock adjustments in bulk within single transactions.

Error handling:
- Uses ValidationException for business rule violations such as invalid status transitions, missing physical quantities, and non-postable documents.
- Provides descriptive error messages for user feedback.

Usage examples:
- Use create() to initiate a stock counting operation with production batch tracking.
- Use post() to finalize physical counts and adjust inventory.
- Use updateBatch() to associate with different production batches during drafting.
- Use cancel() to abort stock counting operations.

**Section sources**
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)
- [StockOpname.php:12-113](file://app/Models/StockOpname.php#L12-L113)
- [ProductionBatch.php:94-115](file://app/Models/ProductionBatch.php#L94-L115)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)

## Architecture Overview
The services layer follows a composition pattern where higher-level services orchestrate lower-level concerns:

- BomExplosionService is read-only and focuses on BOM calculation and shortage analysis.
- StockMovementService encapsulates all write paths for inventory changes and ensures atomicity.
- BatchProgressService provides analytical queries over ProductionBatch and InventoryMovement.
- ExternalBarangSyncService orchestrates API calls, mapping, idempotency, and stock recording.
- DeliveryService manages delivery workflows with production batch validation and stock shipping coordination.
- StockOpnameService handles stock counting operations with production batch tracking and adjustment processing.

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant Sync as "ExternalBarangSyncService"
participant Api as "ExternalBarangApiService"
participant Stock as "StockMovementService"
participant DB as "Database"
Caller->>Sync : sync(warehouse, options)
Sync->>Api : getBarangList(params)
Api-->>Sync : {data, meta}
loop For each unit
Sync->>Sync : validate status and idempotency
alt Dry run
Sync->>Sync : increment synced_count
else Real run
Sync->>Stock : record({type=in_production, item_id, warehouse_id, quantity=1})
Stock->>DB : create movement and update balance
Sync->>DB : create ExternalSyncedBarang
end
end
Sync-->>Caller : result summary
```

**Diagram sources**
- [ExternalBarangSyncService.php:40-221](file://app/Services/ExternalBarangSyncService.php#L40-L221)
- [ExternalBarangApiService.php:33-55](file://app/Services/ExternalBarangApiService.php#L33-L55)
- [StockMovementService.php:23-60](file://app/Services/StockMovementService.php#L23-L60)

## Detailed Component Analysis

### BomExplosionService Analysis
Class diagram:

```mermaid
classDiagram
class BomExplosionService {
+rawMaterials(batch) Collection
-explodeChild(item, quantity, componentsByParent, requirements, path) void
-componentsOf(item, componentsByParent) Collection
}
class ProductionBatch {
+items
+material_warehouse_id
}
class Item {
+getKey()
+item_code
}
class ItemComponent {
+componentItem
+quantity
+is_active
}
class InventoryBalance {
+quantity_on_hand
}
BomExplosionService --> ProductionBatch : "reads"
BomExplosionService --> Item : "reads"
BomExplosionService --> ItemComponent : "reads"
BomExplosionService --> InventoryBalance : "reads"
```

**Diagram sources**
- [BomExplosionService.php:11-157](file://app/Services/BomExplosionService.php#L11-L157)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)
- [Item.php:41-172](file://app/Models/Item.php#L41-L172)
- [ItemComponent.php:19-85](file://app/Models/ItemComponent.php#L19-L85)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)

Flowchart for rawMaterials algorithm:

```mermaid
flowchart TD
Start(["Function Entry"]) --> LoadBatch["Load batch items and warehouse"]
LoadBatch --> LoadComponents["Load active components grouped by parent"]
LoadComponents --> IterateItems["Iterate batch items"]
IterateItems --> ExplodeChildren["Explode children recursively<br/>with cycle prevention"]
ExplodeChildren --> AggregateRequirements["Aggregate required quantities per item"]
AggregateRequirements --> QueryStock["Query stock on hand by item and warehouse"]
QueryStock --> ComputeShortage["Compute shortage = max(required - on_hand, 0)"]
ComputeShortage --> SortResults["Sort by item_code"]
SortResults --> End(["Return collection"])
```

**Diagram sources**
- [BomExplosionService.php:22-107](file://app/Services/BomExplosionService.php#L22-L107)

**Section sources**
- [BomExplosionService.php:11-157](file://app/Services/BomExplosionService.php#L11-L157)

### StockMovementService Analysis
Class diagram:

```mermaid
classDiagram
class StockMovementService {
+record(attributes) InventoryMovement
+recordProductionOutput(attributes) InventoryMovement
+transfer(attributes) array
+transferMany(attributes) array
+delete(movement) void
-onHand(itemId, warehouseId) float
-applyDelta(itemId, warehouseId, delta) void
-ensurePositiveQuantity(quantity) void
}
class InventoryMovement {
+TYPE_IN_PURCHASE
+TYPE_IN_PRODUCTION
+TYPE_OUT_PRODUCTION
+TYPE_TRANSFER_IN
+TYPE_TRANSFER_OUT
+isIncoming() bool
+isOutgoingType(type) bool
}
class InventoryBalance {
+quantity_on_hand
}
class Item {
+components
}
class ProductionBatch {
+material_warehouse_id
}
StockMovementService --> InventoryMovement : "creates"
StockMovementService --> InventoryBalance : "updates"
StockMovementService --> Item : "reads"
StockMovementService --> ProductionBatch : "reads"
```

**Diagram sources**
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [Item.php:41-172](file://app/Models/Item.php#L41-L172)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)

Sequence diagram for recordProductionOutput:

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant Service as "StockMovementService"
participant ItemModel as "Item"
participant BatchModel as "ProductionBatch"
participant Balance as "InventoryBalance"
participant DB as "Database"
Caller->>Service : recordProductionOutput(attributes)
Service->>ItemModel : find with components
Service->>BatchModel : find batch
alt Item and batch exist and have active components
Service->>Service : check stock for each component
alt Insufficient stock
Service-->>Caller : throw ValidationException
else Enough stock
Service->>DB : transaction start
Service->>DB : create output movement
loop For each component
Service->>DB : create outgoing movement (parent_movement_id)
Service->>Balance : applyDelta(-quantity)
end
Service->>DB : transaction commit
Service-->>Caller : return output movement
end
else No item/batch or no components
Service->>DB : transaction start
Service->>DB : create normal movement
Service->>Balance : applyDelta(+/-quantity)
Service->>DB : transaction commit
Service-->>Caller : return movement
end
```

**Diagram sources**
- [StockMovementService.php:68-139](file://app/Services/StockMovementService.php#L68-L139)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)

**Section sources**
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)

### BatchProgressService Analysis
Class diagram:

```mermaid
classDiagram
class BatchProgressService {
+summary() array
+runningBatches(limit) array
+statusCounts() array
+recentCompleted(limit) array
+percentage(planned, actual) float
-runningBatchQuery() Builder
-formatBatchProgress(batch) array
}
class ProductionBatch {
+STATUS_RUNNING
+STATUS_COMPLETED
+statusOptions() array
+items
+movements
}
class InventoryMovement {
+TYPE_IN_PRODUCTION
}
BatchProgressService --> ProductionBatch : "queries"
BatchProgressService --> InventoryMovement : "filters"
```

**Diagram sources**
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)

**Section sources**
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)

### ExternalBarangSyncService Analysis
Class diagram:

```mermaid
classDiagram
class ExternalBarangSyncService {
+sync(warehouse, options) array
#resolveDate(unit) Carbon
}
class ExternalBarangApiService {
+getBarangList(params) array
}
class StockMovementService {
+record(attributes) InventoryMovement
}
class ExternalItemMapping {
+item
+external_variant_id
}
class ExternalSyncedBarang {
+kode_barang
+inventory_movement_id
}
class Warehouse {
+name
}
ExternalBarangSyncService --> ExternalBarangApiService : "uses"
ExternalBarangSyncService --> StockMovementService : "delegates"
ExternalBarangSyncService --> ExternalItemMapping : "reads"
ExternalBarangSyncService --> ExternalSyncedBarang : "writes"
ExternalBarangSyncService --> Warehouse : "reads"
```

**Diagram sources**
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [ExternalBarangApiService.php:10-187](file://app/Services/ExternalBarangApiService.php#L10-L187)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [ExternalItemMapping.php:23-48](file://app/Models/ExternalItemMapping.php#L23-L48)
- [ExternalSyncedBarang.php:23-61](file://app/Models/ExternalSyncedBarang.php#L23-L61)
- [Warehouse.php:12-36](file://app/Models/Warehouse.php#L12-L36)

**Section sources**
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)

### DeliveryService Analysis
Class diagram:

```mermaid
classDiagram
class DeliveryService {
+create(attributes) Delivery
+ship(delivery) Delivery
+updateBatch(delivery, productionBatchId) Delivery
+cancel(delivery) Delivery
-itemLabel(itemId) string
-lineLabel(line) string
}
class Delivery {
+STATUS_DRAFT
+STATUS_SHIPPED
+STATUS_CANCELLED
+isDraft() bool
+isShipped() bool
+lines() HasMany
+movements() HasMany
}
class ProductionBatch {
+validateSelectable(id) string
}
class StockMovementService {
+record(attributes) InventoryMovement
+delete(movement) void
}
DeliveryService --> Delivery : "manages"
DeliveryService --> ProductionBatch : "validates"
DeliveryService --> StockMovementService : "delegates"
```

**Diagram sources**
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [Delivery.php:12-125](file://app/Models/Delivery.php#L12-L125)
- [ProductionBatch.php:94-115](file://app/Models/ProductionBatch.php#L94-L115)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)

Sequence diagram for delivery shipping workflow:

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant Service as "DeliveryService"
participant DeliveryModel as "Delivery"
participant StockSvc as "StockMovementService"
participant DB as "Database"
Caller->>Service : ship(delivery)
Service->>DB : transaction start
Service->>DeliveryModel : lockForUpdate()
Service->>DeliveryModel : validate draft status
Service->>DeliveryModel : load lines with items
Service->>Service : validate quantities
Service->>Service : check stock availability
alt Insufficient stock
Service-->>Caller : throw ValidationException
else Enough stock
loop For each line
Service->>StockSvc : record(outbound movement with production_batch_id)
StockSvc->>DB : create movement and update balance
end
Service->>DeliveryModel : update to shipped status
Service->>DB : transaction commit
Service-->>Caller : return updated delivery
end
```

**Diagram sources**
- [DeliveryService.php:39-122](file://app/Services/DeliveryService.php#L39-L122)
- [Delivery.php:12-125](file://app/Models/Delivery.php#L12-L125)

**Section sources**
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [Delivery.php:12-125](file://app/Models/Delivery.php#L12-L125)

### StockOpnameService Analysis
Class diagram:

```mermaid
classDiagram
class StockOpnameService {
+create(warehouse, attributes) StockOpname
+post(opname) StockOpname
+updateBatch(opname, productionBatchId) StockOpname
+cancel(opname) StockOpname
-generateCode(warehouse) string
}
class StockOpname {
+STATUS_DRAFT
+STATUS_COMPLETED
+STATUS_CANCELLED
+isDraft() bool
+lines() HasMany
+movements() HasMany
}
class ProductionBatch {
+validateSelectable(id) string
}
class StockMovementService {
+record(attributes) InventoryMovement
}
StockOpnameService --> StockOpname : "manages"
StockOpnameService --> ProductionBatch : "validates"
StockOpnameService --> StockMovementService : "delegates"
```

**Diagram sources**
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)
- [StockOpname.php:12-113](file://app/Models/StockOpname.php#L12-L113)
- [ProductionBatch.php:94-115](file://app/Models/ProductionBatch.php#L94-L115)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)

Sequence diagram for stock opname posting workflow:

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant Service as "StockOpnameService"
participant OpnameModel as "StockOpname"
participant StockSvc as "StockMovementService"
participant DB as "Database"
Caller->>Service : post(opname)
Service->>DB : transaction start
Service->>OpnameModel : lockForUpdate()
Service->>OpnameModel : validate draft status
Service->>OpnameModel : load lines with counted quantities
Service->>Service : validate at least one quantity entered
loop For each line with counted quantity
Service->>OpnameModel : get current balance
Service->>Service : calculate delta
alt Delta exists (physical != system)
Service->>StockSvc : record(adjustment movement with production_batch_id)
StockSvc->>DB : create movement and update balance
end
Service->>OpnameModel : update adjustment_quantity
Service->>OpnameModel : update last_counted_at
end
Service->>OpnameModel : update to completed status
Service->>DB : transaction commit
Service-->>Caller : return updated opname
```

**Diagram sources**
- [StockOpnameService.php:71-139](file://app/Services/StockOpnameService.php#L71-L139)
- [StockOpname.php:12-113](file://app/Models/StockOpname.php#L12-L113)

**Section sources**
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)
- [StockOpname.php:12-113](file://app/Models/StockOpname.php#L12-L113)

## Dependency Analysis
The services layer exhibits clear separation of concerns:

- BomExplosionService depends only on read-side models and performs calculations without side effects.
- StockMovementService encapsulates all state-changing operations and enforces constraints at the service boundary.
- BatchProgressService is analytical and relies on efficient Eloquent aggregations.
- ExternalBarangSyncService composes API and stock services, adding integration logic and persistence.
- DeliveryService manages delivery workflows with production batch validation and stock shipping coordination.
- StockOpnameService handles stock counting operations with production batch tracking and adjustment processing.

```mermaid
graph LR
BOM["BomExplosionService"] --> MODEL_BOM["Item, ItemComponent, InventoryBalance, ProductionBatch"]
STOCK["StockMovementService"] --> MODEL_STOCK["InventoryMovement, InventoryBalance, Item, ProductionBatch"]
BATCH["BatchProgressService"] --> MODEL_BATCH["ProductionBatch, InventoryMovement"]
SYNC["ExternalBarangSyncService"] --> MODEL_SYNC["ExternalItemMapping, ExternalSyncedBarang, Warehouse"]
DELIVERY["DeliveryService"] --> MODEL_DELIVERY["Delivery, ProductionBatch"]
OPNAME["StockOpnameService"] --> MODEL_OPNAME["StockOpname, ProductionBatch"]
SYNC --> API["ExternalBarangApiService"]
DELIVERY --> STOCK
OPNAME --> STOCK
```

**Diagram sources**
- [BomExplosionService.php:11-107](file://app/Services/BomExplosionService.php#L11-L107)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)
- [ExternalBarangApiService.php:10-187](file://app/Services/ExternalBarangApiService.php#L10-L187)

**Section sources**
- [BomExplosionService.php:11-107](file://app/Services/BomExplosionService.php#L11-L107)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)

## Performance Considerations
- Batched queries: BomExplosionService aggregates requirements and queries stock by item IDs to minimize round trips.
- Efficient aggregation: BatchProgressService uses withSum to compute planned and actual quantities without loading full collections.
- Concurrency safety: StockMovementService uses lockForUpdate on InventoryBalance rows to prevent race conditions during concurrent updates.
- Idempotency: ExternalBarangSyncService skips duplicate kode_barang entries to avoid redundant processing.
- Pagination control: ExternalBarangSyncService supports configurable limit and page, with all_pages for full dataset processing.
- Early validation: StockMovementService validates shortages before committing bulk operations like transferMany.
- Bulk operations: StockOpnameService uses chunked processing for creating stock opname lines to handle large inventories efficiently.
- Transaction optimization: Both DeliveryService and StockOpnameService use single transactions for complex multi-step operations.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and strategies:

- Insufficient stock errors:
  - Occur in StockMovementService when applying deltas or validating component availability.
  - Check ValidationException messages indicating current stock and required quantities.
  - Verify that inventory balances exist and are updated correctly.

- Negative stock prevention:
  - StockMovementService.applyDelta throws ValidationException if new quantity would be negative.
  - When deleting movements, reverse logic also validates incoming movements cannot be undone if stock is insufficient.

- External API failures:
  - ExternalBarangApiService logs warnings/errors and returns empty payloads on failure.
  - ExternalBarangSyncService catches per-unit exceptions and continues processing other units.

- Mapping gaps:
  - ExternalBarangSyncService tracks unmapped variants and returns metadata for manual configuration.
  - Ensure ExternalItemMapping records are active and correctly mapped to internal items.

- Progress anomalies:
  - BatchProgressService relies on correct types for production movements (TYPE_IN_PRODUCTION).
  - Confirm that production output movements are recorded with the expected type.

- Delivery shipping issues:
  - DeliveryService.ship validates draft status and stock availability before shipping.
  - Check that all delivery lines have positive quantities and sufficient stock exists.
  - Verify production batch associations are valid and not cancelled.

- Stock opname posting problems:
  - StockOpnameService.post requires at least one physical quantity to be entered.
  - Check that stock opname lines have counted quantities before posting.
  - Verify production batch associations are valid for tracking purposes.

**Section sources**
- [StockMovementService.php:104-118](file://app/Services/StockMovementService.php#L104-L118)
- [StockMovementService.php:321-344](file://app/Services/StockMovementService.php#L321-L344)
- [ExternalBarangApiService.php:33-80](file://app/Services/ExternalBarangApiService.php#L33-L80)
- [ExternalBarangSyncService.php:189-194](file://app/Services/ExternalBarangSyncService.php#L189-L194)
- [DeliveryService.php:45-94](file://app/Services/DeliveryService.php#L45-L94)
- [StockOpnameService.php:77-91](file://app/Services/StockOpnameService.php#L77-L91)

## Conclusion
The services layer cleanly separates concerns across BOM calculations, inventory operations, production analytics, external synchronization, delivery management, and stock counting. BomExplosionService provides read-only insights, StockMovementService guarantees consistent state changes, BatchProgressService delivers actionable metrics, ExternalBarangSyncService integrates external data safely, DeliveryService manages outbound logistics with production batch tracking, and StockOpnameService handles physical inventory verification with production batch association. By leveraging transactions, validation, batching, and idempotency, the system maintains reliability and performance under real-world usage. Developers should rely on these services for all inventory, production, delivery, and stock counting workflows and extend them by composing existing capabilities rather than duplicating logic.

[No sources needed since this section summarizes without analyzing specific files]