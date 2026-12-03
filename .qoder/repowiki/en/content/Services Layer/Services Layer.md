# Services Layer

<cite>
**Referenced Files in This Document**
- [BomExplosionService.php](file://app/Services/BomExplosionService.php)
- [StockMovementService.php](file://app/Services/StockMovementService.php)
- [BatchProgressService.php](file://app/Services/BatchProgressService.php)
- [ExternalBarangSyncService.php](file://app/Services/ExternalBarangSyncService.php)
- [DeliveryService.php](file://app/Services/DeliveryService.php)
- [StockOpnameService.php](file://app/Services/StockOpnameService.php)
- [StockTransactionReportService.php](file://app/Services/StockTransactionReportService.php)
- [StockTransactionReportExcelService.php](file://app/Services/StockTransactionReportExcelService.php)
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
- Added new StockTransactionReportService section documenting stock transaction report generation with comprehensive filtering and summarization
- Added new StockTransactionReportExcelService section documenting Excel export functionality following established architectural patterns
- Updated architecture diagrams to include new reporting services
- Enhanced dependency analysis to show reporting service relationships
- Added new sections for stock transaction reporting workflows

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
This document explains the services layer architecture for inventory, production, deliveries, stock counting, external synchronization, and stock transaction reporting. It focuses on eight core service classes:

- BomExplosionService: calculates raw material requirements from a production batch by exploding active BOM components.
- StockMovementService: records stock movements, transfers, production outputs, and updates inventory balances safely with transactions.
- BatchProgressService: computes production progress summaries, running batches, status counts, and recent completed batches.
- ExternalBarangSyncService: synchronizes finished goods from an external API into local inventory using mappings and idempotency.
- DeliveryService: manages delivery documents with production batch validation, stock shipping, and cancellation workflows.
- StockOpnameService: handles physical stock counting operations with production batch tracking and adjustment processing.
- StockTransactionReportService: generates comprehensive stock transaction reports with advanced filtering, summarization, and data aggregation.
- StockTransactionReportExcelService: exports stock transaction reports to Excel format with professional formatting and structured sections.

The services collaborate through shared models and composition patterns. Transaction boundaries, validation, error handling, and performance techniques are documented to help developers understand how to use and extend these services safely.

## Project Structure
The services live under app/Services and operate over domain models under app/Models. The main relationships are:

- BomExplosionService reads ProductionBatch, Item, ItemComponent, and InventoryBalance to compute required raw materials.
- StockMovementService writes InventoryMovement and updates InventoryBalance.
- BatchProgressService reads ProductionBatch and InventoryMovement to calculate progress metrics.
- ExternalBarangSyncService composes ExternalBarangApiService and StockMovementService, and persists ExternalSyncedBarang and ExternalItemMapping references.
- DeliveryService manages delivery documents with production batch validation and coordinates stock shipping through StockMovementService.
- StockOpnameService handles stock counting operations with production batch tracking and creates adjustment movements via StockMovementService.
- StockTransactionReportService queries InventoryMovement with comprehensive filters and generates aggregated summaries for reporting.
- StockTransactionReportExcelService formats and exports report data to Excel with professional styling and structured sections.

```mermaid
graph TB
subgraph "Services"
BOM["BomExplosionService"]
STOCK["StockMovementService"]
BATCH["BatchProgressService"]
SYNC["ExternalBarangSyncService"]
DELIVERY["DeliveryService"]
OPNAME["StockOpnameService"]
REPORT["StockTransactionReportService"]
EXCEL["StockTransactionReportExcelService"]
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
DIV["Division"]
VENDOR["Vendor"]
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
REPORT --> IM
REPORT --> ITEM
REPORT --> WH
REPORT --> DIV
REPORT --> VENDOR
REPORT --> PB
EXCEL --> REPORT
```

**Diagram sources**
- [BomExplosionService.php:11-107](file://app/Services/BomExplosionService.php#L11-L107)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)
- [StockTransactionReportService.php:20-262](file://app/Services/StockTransactionReportService.php#L20-L262)
- [StockTransactionReportExcelService.php:19-331](file://app/Services/StockTransactionReportExcelService.php#L19-L331)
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
- [StockTransactionReportService.php:20-262](file://app/Services/StockTransactionReportService.php#L20-L262)
- [StockTransactionReportExcelService.php:19-331](file://app/Services/StockTransactionReportExcelService.php#L19-L331)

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

### StockTransactionReportService
Responsibilities:
- Generate comprehensive stock transaction reports with advanced filtering capabilities.
- Apply multiple filter criteria including division, type, warehouse, item, vendor, production batch, and date ranges.
- Perform text search across item codes, names, warehouse names, vendor names, and batch codes.
- Calculate aggregated summaries by transaction type and warehouse location.
- Compute total incoming and outgoing quantities with movement counts.
- Format period labels and filter descriptions for display purposes.

Key methods:
- query(array $filters): Builder
  - Parameters:
    - filters: Array containing division_id, type, warehouse_id, item_id, vendor_id, production_batch_id, from, until, and search parameters.
  - Returns:
    - Eloquent Builder with applied filters and eager loading of related models.
  - Business logic:
    - Applies conditional filters using Laravel's when() method for optional parameters.
    - Eager loads item.division, item.baseUom, warehouse, productionBatch, and vendor relationships.
    - Implements complex search across multiple related models using whereHas clauses.
    - Orders results by occurred_at and id for consistent pagination.

- build(array $filters): array
  - Parameters:
    - filters: Same filter structure as query() method.
  - Returns:
    - Complete report array containing movements, summaries, totals, and metadata.
  - Business logic:
    - Executes query and retrieves all matching movements.
    - Generates type summaries with incoming/outgoing breakdowns.
    - Creates warehouse summaries with aggregated statistics.
    - Calculates total incoming and outgoing quantities.
    - Formats period labels and filter descriptions.
    - Includes generated timestamp for audit purposes.

Private helper methods:
- typeSummaries(Collection $movements): array
  - Groups movements by type and calculates incoming/outgoing totals per type.
- warehouseSummaries(Collection $movements): array
  - Groups movements by warehouse and calculates statistics per location.
- sumIncoming(Collection $movements): float
  - Sums quantities for incoming movements only.
- sumOutgoing(Collection $movements): float
  - Sums quantities for outgoing movements only.
- periodLabel(array $filters): string
  - Generates human-readable period description from date filters.
- Various label methods (typeLabel, divisionLabel, warehouseLabel, itemLabel, vendorLabel, batchLabel)
  - Convert filter IDs to human-readable labels for display.

Usage examples:
- Use build(filters) to generate complete report data for PDF or Excel export.
- Use query(filters) to get filtered movements for custom processing.
- Combine with StockTransactionReportExcelService for Excel export functionality.

**Section sources**
- [StockTransactionReportService.php:20-262](file://app/Services/StockTransactionReportService.php#L20-L262)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)
- [Item.php:41-172](file://app/Models/Item.php#L41-L172)
- [Warehouse.php:12-36](file://app/Models/Warehouse.php#L12-L36)
- [Division.php](file://app/Models/Division.php)
- [Vendor.php](file://app/Models/Vendor.php)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)

### StockTransactionReportExcelService
Responsibilities:
- Export stock transaction reports to professionally formatted Excel files.
- Create structured sections including report identity, type summaries, warehouse summaries, and detailed transactions.
- Apply consistent styling with headers, bold text, alignment, and color schemes.
- Handle empty states and provide meaningful messages when no data matches filters.
- Support streaming downloads for large datasets.

Key methods:
- write(array $report, string $filePath = 'php://output'): void
  - Parameters:
    - report: Complete report data from StockTransactionReportService.build().
    - filePath: Output file path or stream (defaults to php://output for direct download).
  - Returns:
    - Void, writes directly to file or stream.
  - Business logic:
    - Initializes OpenSpout Writer and configures sheet properties.
    - Sets column widths for optimal readability.
    - Iterates through formatted rows and adds them to the sheet.
    - Closes writer and finalizes the Excel file.

Private helper methods:
- rows(array $report): array<int, Row>
  - Generates all rows for the Excel file including header, metadata, and data sections.
- typeSection(array $report): array<int, Row>
  - Creates the "REKAP PER JENIS TRANSAKSI" section with type-based summaries.
- warehouseSection(array $report): array<int, Row>
  - Creates the "REKAP PER GUDANG" section with warehouse-based summaries.
- detailSection(array $report): array<int, Row>
  - Creates the "RINCIAN TRANSAKSI STOK" section with individual transaction details.
- metaRow(string $label, string|int|float|null $value, ?Style $valueStyle = null): Row
  - Creates metadata rows with label-value pairs.
- headerRow(array $labels): Row
  - Creates styled header rows for table sections.
- footerText(array $report): string
  - Generates footer text with generation timestamp and movement count.

Styling system:
- Title style: Bold, 12pt font for main headings.
- Muted style: 9pt gray font for secondary information.
- Meta styles: Bold, 8pt gray labels with bold values.
- Section styles: Bold gray text for section headers.
- Header styles: Bold, 8pt gray with light gray background.
- Date style: Custom date formatting (dd/mm/yyyy hh:mm).
- Quantity styles: Right-aligned with thousand separators.
- Count styles: Gray, right-aligned numbers.

Usage examples:
- Use write(report) to export report data to Excel format.
- Combine with StockTransactionReportService for complete reporting workflow.
- Support both file storage and streaming downloads.

**Section sources**
- [StockTransactionReportExcelService.php:19-331](file://app/Services/StockTransactionReportExcelService.php#L19-L331)
- [StockTransactionReportService.php:20-262](file://app/Services/StockTransactionReportService.php#L20-L262)

## Architecture Overview
The services layer follows a composition pattern where higher-level services orchestrate lower-level concerns:

- BomExplosionService is read-only and focuses on BOM calculation and shortage analysis.
- StockMovementService encapsulates all write paths for inventory changes and ensures atomicity.
- BatchProgressService provides analytical queries over ProductionBatch and InventoryMovement.
- ExternalBarangSyncService orchestrates API calls, mapping, idempotency, and stock recording.
- DeliveryService manages delivery workflows with production batch validation and stock shipping coordination.
- StockOpnameService handles stock counting operations with production batch tracking and adjustment processing.
- StockTransactionReportService provides comprehensive reporting with advanced filtering and aggregation.
- StockTransactionReportExcelService formats and exports report data to professional Excel documents.

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant ReportSvc as "StockTransactionReportService"
participant ExcelSvc as "StockTransactionReportExcelService"
participant DB as "Database"
Caller->>ReportSvc : build(filters)
ReportSvc->>DB : query with filters and joins
DB-->>ReportSvc : movements collection
ReportSvc->>ReportSvc : calculate summaries and totals
ReportSvc-->>Caller : report array
Caller->>ExcelSvc : write(report)
ExcelSvc->>ExcelSvc : format rows and styles
ExcelSvc->>DB : stream Excel file
ExcelSvc-->>Caller : downloaded file
```

**Diagram sources**
- [StockTransactionReportService.php:96-121](file://app/Services/StockTransactionReportService.php#L96-L121)
- [StockTransactionReportExcelService.php:117-141](file://app/Services/StockTransactionReportExcelService.php#L117-L141)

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

### StockTransactionReportService Analysis
Class diagram:

```mermaid
classDiagram
class StockTransactionReportService {
+query(filters) Builder
+build(filters) array
-typeSummaries(movements) array
-warehouseSummaries(movements) array
-sumIncoming(movements) float
-sumOutgoing(movements) float
-periodLabel(filters) string
-typeLabel(type) string
-divisionLabel(divisionId) string
-warehouseLabel(warehouseId) string
-itemLabel(itemId) string
-vendorLabel(vendorId) string
-batchLabel(batchId) string
}
class InventoryMovement {
+type
+quantity
+occurred_at
+item_id
+warehouse_id
+vendor_id
+production_batch_id
+isIncoming() bool
}
class Item {
+item_code
+item_name
+division_id
+baseUom
}
class Warehouse {
+name
}
class Division {
+name
}
class Vendor {
+name
}
class ProductionBatch {
+batch_code
}
StockTransactionReportService --> InventoryMovement : "queries"
StockTransactionReportService --> Item : "reads"
StockTransactionReportService --> Warehouse : "reads"
StockTransactionReportService --> Division : "reads"
StockTransactionReportService --> Vendor : "reads"
StockTransactionReportService --> ProductionBatch : "reads"
```

**Diagram sources**
- [StockTransactionReportService.php:20-262](file://app/Services/StockTransactionReportService.php#L20-L262)
- [InventoryMovement.php:28-190](file://app/Models/InventoryMovement.php#L28-L190)
- [Item.php:41-172](file://app/Models/Item.php#L41-L172)
- [Warehouse.php:12-36](file://app/Models/Warehouse.php#L12-L36)
- [Division.php](file://app/Models/Division.php)
- [Vendor.php](file://app/Models/Vendor.php)
- [ProductionBatch.php:22-116](file://app/Models/ProductionBatch.php#L22-L116)

Flowchart for report building process:

```mermaid
flowchart TD
Start(["Build Report"]) --> QueryMovements["Execute filtered query"]
QueryMovements --> GetMovements["Get movements collection"]
GetMovements --> TypeSummaries["Calculate type summaries"]
GetMovements --> WarehouseSummaries["Calculate warehouse summaries"]
TypeSummaries --> SumTotals["Sum incoming/outgoing totals"]
WarehouseSummaries --> SumTotals
SumTotals --> FormatLabels["Format period and filter labels"]
FormatLabels --> ReturnReport["Return complete report array"]
```

**Diagram sources**
- [StockTransactionReportService.php:96-121](file://app/Services/StockTransactionReportService.php#L96-L121)

**Section sources**
- [StockTransactionReportService.php:20-262](file://app/Services/StockTransactionReportService.php#L20-L262)

### StockTransactionReportExcelService Analysis
Class diagram:

```mermaid
classDiagram
class StockTransactionReportExcelService {
+write(report, filePath) void
-rows(report) array
-typeSection(report) array
-warehouseSection(report) array
-detailSection(report) array
-metaRow(label, value, style) Row
-headerRow(labels) Row
-footerText(report) string
}
class Style {
+setFontBold()
+setFontSize(size)
+setFormat(format)
+setCellAlignment(alignment)
+setBackgroundColor(color)
+setShouldWrapText()
}
class Row {
+fromValues(values, style)
+fromArray(cells)
}
class Cell {
+fromValue(value, style)
}
StockTransactionReportExcelService --> Row : "creates"
StockTransactionReportExcelService --> Cell : "creates"
StockTransactionReportExcelService --> Style : "uses"
```

**Diagram sources**
- [StockTransactionReportExcelService.php:19-331](file://app/Services/StockTransactionReportExcelService.php#L19-L331)

Sequence diagram for Excel export workflow:

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant ExcelSvc as "StockTransactionReportExcelService"
participant Writer as "OpenSpout Writer"
participant Sheet as "Excel Sheet"
Caller->>ExcelSvc : write(report, filePath)
ExcelSvc->>Writer : openToFile(filePath)
ExcelSvc->>Sheet : setName("Laporan Transaksi Stok")
loop For each row
ExcelSvc->>ExcelSvc : generate formatted row
ExcelSvc->>Sheet : addRow(row)
end
ExcelSvc->>Writer : close()
ExcelSvc-->>Caller : file written
```

**Diagram sources**
- [StockTransactionReportExcelService.php:117-141](file://app/Services/StockTransactionReportExcelService.php#L117-L141)

**Section sources**
- [StockTransactionReportExcelService.php:19-331](file://app/Services/StockTransactionReportExcelService.php#L19-L331)

## Dependency Analysis
The services layer exhibits clear separation of concerns:

- BomExplosionService depends only on read-side models and performs calculations without side effects.
- StockMovementService encapsulates all state-changing operations and enforces constraints at the service boundary.
- BatchProgressService is analytical and relies on efficient Eloquent aggregations.
- ExternalBarangSyncService composes API and stock services, adding integration logic and persistence.
- DeliveryService manages delivery workflows with production batch validation and stock shipping coordination.
- StockOpnameService handles stock counting operations with production batch tracking and adjustment processing.
- StockTransactionReportService provides comprehensive reporting with multi-model dependencies and advanced filtering.
- StockTransactionReportExcelService formats report data for Excel export with professional styling.

```mermaid
graph LR
BOM["BomExplosionService"] --> MODEL_BOM["Item, ItemComponent, InventoryBalance, ProductionBatch"]
STOCK["StockMovementService"] --> MODEL_STOCK["InventoryMovement, InventoryBalance, Item, ProductionBatch"]
BATCH["BatchProgressService"] --> MODEL_BATCH["ProductionBatch, InventoryMovement"]
SYNC["ExternalBarangSyncService"] --> MODEL_SYNC["ExternalItemMapping, ExternalSyncedBarang, Warehouse"]
DELIVERY["DeliveryService"] --> MODEL_DELIVERY["Delivery, ProductionBatch"]
OPNAME["StockOpnameService"] --> MODEL_OPNAME["StockOpname, ProductionBatch"]
REPORT["StockTransactionReportService"] --> MODEL_REPORT["InventoryMovement, Item, Warehouse, Division, Vendor, ProductionBatch"]
EXCEL["StockTransactionReportExcelService"] --> MODEL_EXCEL["Report Data, Styles"]
SYNC --> API["ExternalBarangApiService"]
DELIVERY --> STOCK
OPNAME --> STOCK
EXCEL --> REPORT
```

**Diagram sources**
- [BomExplosionService.php:11-107](file://app/Services/BomExplosionService.php#L11-L107)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)
- [StockTransactionReportService.php:20-262](file://app/Services/StockTransactionReportService.php#L20-L262)
- [StockTransactionReportExcelService.php:19-331](file://app/Services/StockTransactionReportExcelService.php#L19-L331)
- [ExternalBarangApiService.php:10-187](file://app/Services/ExternalBarangApiService.php#L10-L187)

**Section sources**
- [BomExplosionService.php:11-107](file://app/Services/BomExplosionService.php#L11-L107)
- [StockMovementService.php:16-397](file://app/Services/StockMovementService.php#L16-L397)
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [ExternalBarangSyncService.php:14-241](file://app/Services/ExternalBarangSyncService.php#L14-L241)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [StockOpnameService.php:15-199](file://app/Services/StockOpnameService.php#L15-L199)
- [StockTransactionReportService.php:20-262](file://app/Services/StockTransactionReportService.php#L20-L262)
- [StockTransactionReportExcelService.php:19-331](file://app/Services/StockTransactionReportExcelService.php#L19-L331)

## Performance Considerations
- Batched queries: BomExplosionService aggregates requirements and queries stock by item IDs to minimize round trips.
- Efficient aggregation: BatchProgressService uses withSum to compute planned and actual quantities without loading full collections.
- Concurrency safety: StockMovementService uses lockForUpdate on InventoryBalance rows to prevent race conditions during concurrent updates.
- Idempotency: ExternalBarangSyncService skips duplicate kode_barang entries to avoid redundant processing.
- Pagination control: ExternalBarangSyncService supports configurable limit and page, with all_pages for full dataset processing.
- Early validation: StockMovementService validates shortages before committing bulk operations like transferMany.
- Bulk operations: StockOpnameService uses chunked processing for creating stock opname lines to handle large inventories efficiently.
- Transaction optimization: Both DeliveryService and StockOpnameService use single transactions for complex multi-step operations.
- Eager loading: StockTransactionReportService uses with() to eagerly load related models and prevent N+1 queries.
- Conditional filtering: StockTransactionReportService uses Laravel's when() method for efficient optional filter application.
- Streaming export: StockTransactionReportExcelService supports streaming downloads for large datasets without memory issues.
- Styled formatting: StockTransactionReportExcelService pre-defines reusable styles to optimize Excel file generation performance.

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

- Report filtering issues:
  - StockTransactionReportService.query may return unexpected results if filter parameters are malformed.
  - Verify that division_id, warehouse_id, item_id, vendor_id, and production_batch_id are valid IDs.
  - Check date range filters (from, until) are properly formatted dates.
  - Search parameter performs case-insensitive LIKE queries across multiple fields.

- Excel export problems:
  - StockTransactionReportExcelService.write may fail if report data structure is incomplete.
  - Ensure report contains all required keys: movements, types, warehouses, totals, and filters.
  - Check that generated_by field is set for proper footer attribution.
  - Verify OpenSpout library is properly installed and configured.

**Section sources**
- [StockMovementService.php:104-118](file://app/Services/StockMovementService.php#L104-L118)
- [StockMovementService.php:321-344](file://app/Services/StockMovementService.php#L321-L344)
- [ExternalBarangApiService.php:33-80](file://app/Services/ExternalBarangApiService.php#L33-L80)
- [ExternalBarangSyncService.php:189-194](file://app/Services/ExternalBarangSyncService.php#L189-L194)
- [DeliveryService.php:45-94](file://app/Services/DeliveryService.php#L45-L94)
- [StockOpnameService.php:77-91](file://app/Services/StockOpnameService.php#L77-L91)
- [StockTransactionReportService.php:27-80](file://app/Services/StockTransactionReportService.php#L27-L80)
- [StockTransactionReportExcelService.php:117-141](file://app/Services/StockTransactionReportExcelService.php#L117-L141)

## Conclusion
The services layer cleanly separates concerns across BOM calculations, inventory operations, production analytics, external synchronization, delivery management, stock counting, and comprehensive stock transaction reporting. BomExplosionService provides read-only insights, StockMovementService guarantees consistent state changes, BatchProgressService delivers actionable metrics, ExternalBarangSyncService integrates external data safely, DeliveryService manages outbound logistics with production batch tracking, StockOpnameService handles physical inventory verification with production batch association, StockTransactionReportService generates detailed reports with advanced filtering and aggregation, and StockTransactionReportExcelService exports professional Excel documents with structured sections and styling. By leveraging transactions, validation, batching, idempotency, eager loading, and streaming exports, the system maintains reliability and performance under real-world usage. Developers should rely on these services for all inventory, production, delivery, stock counting, and reporting workflows and extend them by composing existing capabilities rather than duplicating logic.

[No sources needed since this section summarizes without analyzing specific files]