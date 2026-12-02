# Stock Movement Service

<cite>
**Referenced Files in This Document**   
- [StockMovementService.php](file://app/Services/StockMovementService.php)
- [ProductionOutputService.php](file://app/Services/ProductionOutputService.php)
- [InventoryMovement.php](file://app/Models/InventoryMovement.php)
- [InventoryBalance.php](file://app/Models/InventoryBalance.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [ItemComponent.php](file://app/Models/ItemComponent.php)
- [StockOpnameService.php](file://app/Services/StockOpnameService.php)
- [ProductionOutput.php](file://app/Filament/Pages/ProductionOutput.php)
- [CreateInventoryMovement.php](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php)
- [InventoryMovementResource.php](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php)
- [StockMovementTest.php](file://tests/Feature/StockMovementTest.php)
- [StockOpnameTest.php](file://tests/Feature/StockOpnameTest.php)
- [ProductionOutputTest.php](file://tests/Feature/ProductionOutputTest.php)
</cite>

## Update Summary
**Changes Made**   
- Enhanced documentation for the new `consume_components` field functionality in inventory movements for production output processing
- Updated production output section to detail material consumption control and component-based automatic stock deduction
- Added comprehensive coverage of the toggle mechanism for enabling/disabling automatic material consumption
- Enhanced examples to show both scenarios: with and without automatic material consumption
- Updated validation rules and error handling for component consumption scenarios
- Added UI integration details for the `consume_components` toggle field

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
- Integration with `ProductionOutputService` for sophisticated production output recording with material composition calculations and detailed preview reports
- **New**: Enhanced support for controlling automatic material consumption through the `consume_components` field, allowing users to record production outputs with or without automatic raw material deduction

The service is designed to keep physical stock balances consistent while maintaining an auditable history of every change through `InventoryMovement` records, with enhanced support for processing multiple items in a single transaction and sophisticated production output handling through dedicated business logic services. The new `consume_components` field provides granular control over whether production outputs should automatically deduct required materials from the batch's material warehouse.

## Project Structure
The stock movement domain centers around a service layer that coordinates models and database transactions with enhanced production output capabilities:
- `StockMovementService` orchestrates movement recording (single and bulk), transfer logic, production output with configurable material consumption, batch association management, and deletion with balance reversal.
- `ProductionOutputService` provides sophisticated business logic for production output recording, including material composition calculations, stock validation, atomic transaction processing, and detailed material preview reports.
- `InventoryMovement` represents each recorded change and provides type helpers for incoming/outgoing classification.
- `InventoryBalance` stores the current on-hand quantity per item and warehouse.
- `ProductionBatch` and `ItemComponent` support automatic material consumption during production output and batch association management.
- `StockOpnameService` integrates with stock adjustments and uses movement types for reconciliation.
- `ProductionOutput` Filament page provides UI integration for production output recording with real-time material preview.
- **New**: Form fields and UI components now include the `consume_components` toggle for controlling automatic material consumption behavior.

```mermaid
graph TB
subgraph "Service Layer"
SMS["StockMovementService"]
POS["ProductionOutputService"]
SOS["StockOpnameService"]
CIM["CreateInventoryMovement"]
end
subgraph "UI Layer"
PO["ProductionOutput Page"]
IMR["InventoryMovementResource"]
CM["CreateInventoryMovement"]
end
subgraph "Domain Models"
IM["InventoryMovement"]
IB["InventoryBalance"]
PB["ProductionBatch"]
IC["ItemComponent"]
PS["ProductionSetting"]
DIV["Division"]
end
POS --> SMS
PO --> POS
SMS --> IM
SMS --> IB
SMS --> PB
SMS --> IC
SOS --> IM
SOS --> IB
CIM --> SMS
PO --> PS
PO --> DIV
CM --> SMS
```

**Diagram sources**
- [StockMovementService.php:18-591](file://app/Services/StockMovementService.php#L18-L591)
- [ProductionOutputService.php:15-210](file://app/Services/ProductionOutputService.php#L15-L210)
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [InventoryMovement.php:28-234](file://app/Models/InventoryMovement.php#L28-L234)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:22-170](file://app/Models/ProductionBatch.php#L22-L170)
- [ItemComponent.php:19-86](file://app/Models/ItemComponent.php#L19-L86)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)

**Section sources**
- [StockMovementService.php:18-591](file://app/Services/StockMovementService.php#L18-L591)
- [ProductionOutputService.php:15-210](file://app/Services/ProductionOutputService.php#L15-L210)
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [InventoryMovement.php:28-234](file://app/Models/InventoryMovement.php#L28-L234)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:22-170](file://app/Models/ProductionBatch.php#L22-L170)
- [ItemComponent.php:19-86](file://app/Models/ItemComponent.php#L19-L86)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)

## Core Components
- `StockMovementService`: Provides public methods for recording single movements, bulk multi-item transactions, producing finished goods with configurable material consumption, transferring stock between warehouses, bulk transfers, managing production batch associations, and deleting movements with balance reversal.
- `ProductionOutputService`: Provides sophisticated business logic for production output recording, including material composition calculations, stock validation, atomic transaction processing, and detailed material preview reports.
- `InventoryMovement`: Defines movement types (purchase in, production in, production out, other out, transfer in/out, adjustment in/out), helper methods for direction checks, signed quantity, and relationships to items, warehouses, batches, opnames, requests, parent movements, and creators.
- `InventoryBalance`: Stores per-item, per-warehouse on-hand quantities and minimum thresholds; used by the service to enforce non-negative balances.
- `ProductionBatch` and `ItemComponent`: Provide batch context and component recipes used by production output to calculate required materials and manage batch associations.
- `StockOpnameService`: Creates stock opname documents and posts adjustments that generate adjustment movements; it complements the movement service rather than replacing it.
- `ProductionOutput`: Filament page that provides UI integration for production output recording with real-time material preview and validation.
- **New**: Form integration includes the `consume_components` toggle field that allows users to control whether production outputs automatically deduct materials based on item components.

Key responsibilities:
- Validate positive quantities and sufficient stock before applying deltas.
- Support both single and multi-item transactions within atomic database operations.
- Aggregate duplicate item rows and validate all items before committing changes.
- Ensure all changes are wrapped in database transactions.
- Maintain auditability via movement records and optional grouping identifiers.
- Support reversals when deleting movements or canceling transfers.
- Manage production batch associations without altering stock quantities or balances.
- Provide sophisticated production output handling with configurable material consumption through the `consume_components` field.

**Section sources**
- [StockMovementService.php:18-591](file://app/Services/StockMovementService.php#L18-L591)
- [ProductionOutputService.php:15-210](file://app/Services/ProductionOutputService.php#L15-L210)
- [InventoryMovement.php:33-234](file://app/Models/InventoryMovement.php#L33-L234)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:59-170](file://app/Models/ProductionBatch.php#L59-L170)
- [ItemComponent.php:36-86](file://app/Models/ItemComponent.php#L36-L86)
- [StockOpnameService.php:14-42](file://app/Services/StockOpnameService.php#L14-L42)
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [CreateInventoryMovement.php:51-57](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L51-L57)

## Architecture Overview
The service enforces a strict separation between business rules and persistence with enhanced multi-item transaction support and sophisticated production output handling with configurable material consumption:
- Input validation occurs early (positive quantity, warehouse constraints, item aggregation).
- Business rules check availability across all items before mutating state.
- Database transactions guarantee atomicity across related writes for both single and multi-item operations.
- Balance updates use row-level locking to prevent race conditions.
- Batch association updates are performed atomically without affecting stock quantities.
- Multi-item transactions aggregate quantities, validate all items, and roll back entirely if any item fails validation.
- Production output processing includes sophisticated material composition calculations, stock validation, and detailed preview reports with configurable material consumption control.

```mermaid
sequenceDiagram
participant Caller as "Caller"
participant PO as "ProductionOutput"
participant POS as "ProductionOutputService"
participant SMS as "StockMovementService"
participant DB as "Database"
participant IM as "InventoryMovement"
participant IB as "InventoryBalance"
Caller->>PO : submit production output form
PO->>POS : record(divisionId, itemId, quantity, consumeComponents)
POS->>POS : validate components & settings
POS->>POS : materialPreview() for display
POS->>SMS : recordProductionOutput(attributes)
SMS->>SMS : check consume_components flag
alt consume_components = true
SMS->>SMS : calculate required materials
SMS->>SMS : ensureSufficientStock()
SMS->>DB : begin transaction
SMS->>IM : create output movement
loop For each component
SMS->>IM : create child consumption movement
SMS->>IB : lockForUpdate() + applyDelta(delta)
end
else consume_components = false
SMS->>DB : begin transaction
SMS->>IM : create output movement only
end
DB-->>SMS : commit
SMS-->>POS : output movement
POS-->>PO : success notification
PO-->>Caller : success response
```

**Diagram sources**
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionOutputService.php:129-198](file://app/Services/ProductionOutputService.php#L129-L198)
- [StockMovementService.php:200-279](file://app/Services/StockMovementService.php#L200-L279)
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
- [StockMovementService.php:582-589](file://app/Services/StockMovementService.php#L582-L589)
- [InventoryMovement.php:161-179](file://app/Models/InventoryMovement.php#L161-L179)

### Multi-Item Transaction Recording (`recordMany`)
**Updated** - Enhanced with `consume_components` field support for production output processing

Purpose:
- Record multiple inventory movements in a single transaction with shared attributes and automatic quantity aggregation.

Behavior:
- Validates that the transaction type supports multi-item recording (excludes transfers and delivery outputs).
- Aggregates quantities for duplicate items using `aggregateItemQuantities()`.
- Requires at least one valid item with positive quantity.
- Extracts shared attributes (type, warehouse_id, production_batch_id, vendor_id, etc.).
- **New**: Checks for `consume_components` flag when type is production input and production batch is provided.
- For outgoing transactions, validates sufficient stock across all items using `ensureSufficientStock()`.
- Processes each aggregated item within a single database transaction.
- Supports automatic material consumption for production output when enabled via `consume_components` flag.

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
- **New**: Bulk production output recording with configurable material consumption.

```mermaid
flowchart TD
Start(["Start recordMany"]) --> ValidateType["Validate transaction type"]
ValidateType --> Aggregate["aggregateItemQuantities()"]
Aggregate --> AnyItems{"Any valid items?"}
AnyItems --> |No| ThrowNoItems["Throw ValidationException"]
AnyItems --> |Yes| CheckConsume{"Is production input<br/>with consume_components?"}
CheckConsume --> |Yes| BeginTx["Begin transaction"]
CheckConsume --> |No| CheckOutgoing{"Is outgoing type?"}
CheckOutgoing --> |Yes| EnsureStock["ensureSufficientStock()"]
CheckOutgoing --> |No| BeginTx
EnsureStock --> Shortage{"Any shortage?"}
Shortage --> |Yes| ThrowShortage["Throw ValidationException"]
Shortage --> |No| BeginTx
BeginTx --> LoopItems["Loop aggregated items"]
LoopItems --> ConsumeCheck{"consume_components = true?"}
ConsumeCheck --> |Yes| RecordProduction["recordProductionOutput()"]
ConsumeCheck --> |No| RecordSimple["record()"]
RecordProduction --> Commit["Commit transaction"]
RecordSimple --> Commit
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
**Updated** - Enhanced with configurable material consumption control via `consume_components` field

Purpose:
- Record finished goods output with optional automatic consumption of required materials from the batch's material warehouse, controlled by the `consume_components` attribute.

Behavior:
- Loads the product item with its active components and the production batch.
- **New**: Checks the `consume_components` attribute first; if false, falls back to simple recording without material consumption.
- Calculates required material quantities based on component ratios and output quantity.
- Pre-validates material availability; throws validation error if any component is short.
- Records the output movement and then records child consumption movements linked by `parent_movement_id`.
- Uses the batch's material warehouse when available; otherwise uses the provided warehouse.

Data consistency:
- Entire operation runs in a transaction.
- Child consumption movements reference the parent output movement for traceability.

Validation rules:
- Quantity must be positive.
- Each required material must have sufficient on-hand quantity (only when `consume_components` is true).

Common scenario:
- Producing a batch of finished goods consumes raw materials proportionally when `consume_components` is enabled.

```mermaid
flowchart TD
Start(["Start recordProductionOutput"]) --> CheckConsume{"consume_components = true?"}
CheckConsume --> |No| SimpleRecord["Fallback to record(attributes)"]
CheckConsume --> |Yes| LoadItem["Load item with components<br/>and production batch"]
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
SimpleRecord --> End
Fallback --> End
```

**Diagram sources**
- [StockMovementService.php:200-279](file://app/Services/StockMovementService.php#L200-L279)
- [ProductionBatch.php:59-82](file://app/Models/ProductionBatch.php#L59-L82)
- [ItemComponent.php:36-44](file://app/Models/ItemComponent.php#L36-L44)

**Section sources**
- [StockMovementService.php:200-279](file://app/Services/StockMovementService.php#L200-L279)
- [StockMovementTest.php:450-493](file://tests/Feature/StockMovementTest.php#L450-L493)
- [StockMovementTest.php:518-540](file://tests/Feature/StockMovementTest.php#L518-L540)

### Production Output Service Integration (`ProductionOutputService`)
**Updated** - Enhanced with `consume_components` parameter support

Purpose:
- Provide sophisticated business logic for production output recording, including material composition calculations, stock validation, atomic transaction processing, and detailed material preview reports.

Behavior:
- Validates items with active compositions and stockable properties.
- Manages division-based production settings with fallback to default settings.
- Provides material preview reports showing required quantities, current stock levels, and shortage calculations.
- Records production outputs with automatic material consumption and batch management.
- Integrates with `StockMovementService` for actual movement recording.
- **New**: Passes `consume_components` parameter to control automatic material consumption behavior.

Key features:
- Division-based production settings with warehouse and batch management.
- Real-time material preview with shortage calculations.
- Comprehensive validation for production configurations.
- Atomic transaction processing for production outputs.
- Integration with existing stock movement infrastructure.
- **New**: Configurable material consumption control through `consume_components` parameter.

Validation rules:
- Items must have active compositions and be stockable.
- Production settings must be configured for the selected division.
- Materials must have sufficient stock for the requested quantity (when `consume_components` is true).
- Production batches must be valid and not cancelled.

Common scenarios:
- Recording production output for finished goods with automatic material consumption.
- Semi-material production where components are consumed from raw materials.
- Division-specific production workflows with custom warehouse assignments.
- **New**: Production output recording without automatic material consumption when `consume_components` is disabled.

```mermaid
flowchart TD
Start(["Start ProductionOutputService.record"]) --> ValidateItem["Validate item has active composition"]
ValidateItem --> GetSettings["Get effective production settings"]
GetSettings --> ValidateSettings["Validate settings completeness"]
ValidateSettings --> ValidateBatch["Validate production batch"]
ValidateBatch --> CallMovement["Call StockMovementService.recordProductionOutput<br/>with consume_components flag"]
CallMovement --> ReturnMovement["Return movement"]
```

**Diagram sources**
- [ProductionOutputService.php:129-198](file://app/Services/ProductionOutputService.php#L129-L198)
- [StockMovementService.php:200-279](file://app/Services/StockMovementService.php#L200-L279)

**Section sources**
- [ProductionOutputService.php:15-210](file://app/Services/ProductionOutputService.php#L15-L210)
- [ProductionOutputTest.php:31-64](file://tests/Feature/ProductionOutputTest.php#L31-L64)
- [ProductionOutputTest.php:236-253](file://tests/Feature/ProductionOutputTest.php#L236-L253)

### Material Preview Reports (`materialPreview`)
**New** - Detailed material composition and stock availability reporting

Purpose:
- Generate detailed material preview reports showing required quantities, current stock levels, and shortage calculations for production outputs.

Behavior:
- Loads item components with their associated items.
- Filters active components with positive quantity requirements.
- Retrieves current stock levels from the specified material warehouse.
- Calculates required quantities based on component ratios and output quantity.
- Computes shortage amounts for materials with insufficient stock.
- Returns structured data for UI display with formatting and status indicators.

Data structure:
- Returns array of material objects with code, name, required quantity, on-hand quantity, and shortage amount.
- Includes formatted values suitable for direct UI rendering.
- Provides shortage calculations for materials with insufficient stock.

Common scenarios:
- Real-time material availability checking in production forms.
- Displaying material requirements and stock status to users.
- Preventing production submissions when materials are insufficient.

**Section sources**
- [ProductionOutputService.php:82-121](file://app/Services/ProductionOutputService.php#L82-L121)
- [ProductionOutput.php:235-293](file://app/Filament/Pages/ProductionOutput.php#L235-L293)

### Division-Based Production Settings (`effectiveSetting`)
**New** - Management of division-specific production configurations

Purpose:
- Retrieve effective production settings for a division, with fallback to default settings for missing values.

Behavior:
- Loads default production settings without division association.
- Loads division-specific overrides when provided.
- Merges settings with division overrides taking precedence.
- Returns complete setting object with warehouse and batch information.
- Handles null values gracefully with appropriate defaults.

Settings structure:
- Material warehouse ID and name for raw material storage.
- Output warehouse ID and name for finished goods storage.
- Production batch ID and code for batch tracking.
- Complete object with both IDs and human-readable names.

Common scenarios:
- Division-specific production workflows with custom warehouse assignments.
- Default production settings for divisions without specific configurations.
- Dynamic production configuration management across organizational units.

**Section sources**
- [ProductionOutputService.php:46-74](file://app/Services/ProductionOutputService.php#L46-L74)
- [ProductionOutputTest.php:96-138](file://tests/Feature/ProductionOutputTest.php#L96-L138)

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
- [StockMovementService.php:287-341](file://app/Services/StockMovementService.php#L287-L341)

**Section sources**
- [StockMovementService.php:287-341](file://app/Services/StockMovementService.php#L287-L341)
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
- [StockMovementService.php:349-431](file://app/Services/StockMovementService.php#L349-L431)

**Section sources**
- [StockMovementService.php:349-431](file://app/Services/StockMovementService.php#L349-L431)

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
- [StockMovementService.php:470-497](file://app/Services/StockMovementService.php#L470-L497)
- [StockMovementService.php:504-512](file://app/Services/StockMovementService.php#L504-L512)

**Section sources**
- [StockMovementService.php:470-497](file://app/Services/StockMovementService.php#L470-L497)
- [StockMovementService.php:504-512](file://app/Services/StockMovementService.php#L504-L512)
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
- [StockMovementService.php:437-462](file://app/Services/StockMovementService.php#L437-L462)

**Section sources**
- [StockMovementService.php:437-462](file://app/Services/StockMovementService.php#L437-L462)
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

### Form Integration for `consume_components` Field
**New** - UI integration for controlling automatic material consumption

Purpose:
- Provide user interface controls for toggling automatic material consumption during production output recording.

Behavior:
- Displays a toggle field labeled "Potong material sesuai komposisi" (Cut materials according to composition).
- Shows the field only for production input movements with a selected production batch.
- Defaults to enabled (true) for automatic material consumption.
- Provides helper text explaining that active materials in item composition will be automatically deducted from the batch's material warehouse.
- Integrates with the component consumption preview to show what materials will be consumed.

Validation rules:
- Field is only visible for production input movements with production batch selected.
- Field is hidden for external mode operations.
- Default value is true for automatic material consumption.

Common scenarios:
- Users can choose to record production output without automatically consuming materials.
- Production managers can control whether material consumption happens automatically or manually.
- Quality control scenarios where materials are tracked separately from production output.

```mermaid
flowchart TD
Start(["Form renders"]) --> CheckType{"Type = IN_PRODUCTION?"}
CheckType --> |No| HideField["Hide consume_components field"]
CheckType --> |Yes| CheckBatch{"Has production_batch_id?"}
CheckBatch --> |No| HideField
CheckBatch --> |Yes| CheckExternal{"External mode?"}
CheckExternal --> |Yes| HideField
CheckExternal --> |No| ShowField["Show consume_components toggle<br/>default = true"]
ShowField --> Preview["Show component_consumption_preview"]
```

**Diagram sources**
- [InventoryMovementResource.php:272-286](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L272-L286)
- [CreateInventoryMovement.php:51-57](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L51-L57)

**Section sources**
- [InventoryMovementResource.php:272-286](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L272-L286)
- [CreateInventoryMovement.php:51-57](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L51-L57)

## Dependency Analysis
The service depends on several models and utilities with enhanced production output integration and configurable material consumption:
- `InventoryMovement` for movement creation and type classification.
- `InventoryBalance` for reading and updating on-hand quantities.
- `ProductionBatch` and `ItemComponent` for production output material calculation and batch association management.
- `ProductionOutputService` for sophisticated production output business logic and material preview generation.
- Laravel's `DB::transaction` for atomicity.
- `ValidationException` for structured validation errors.
- `CreateInventoryMovement` for UI integration and routing to appropriate service methods.
- **New**: Form integration includes the `consume_components` field handling for production output scenarios.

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
+onHand(itemId, warehouseId)
+applyDelta(itemId, warehouseId, delta)
+ensurePositiveQuantity(quantity)
+aggregateItemQuantities(rows)
+ensureSufficientStock(quantities, warehouseId)
+hasMovementsOutsideBatch(movementIds, productionBatchId)
}
class ProductionOutputService {
+itemsWithCompositionQuery()
+effectiveSetting(divisionId)
+materialPreview(item, quantity, materialWarehouseId)
+record(divisionId, itemId, quantity, occurredAt, note)
+hasActiveComponents(item)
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
ProductionOutputService --> StockMovementService : "uses for movements"
StockMovementService --> InventoryMovement : "creates/updates"
StockMovementService --> InventoryBalance : "updates"
StockMovementService --> ProductionBatch : "reads/validates"
StockMovementService --> ItemComponent : "reads"
CreateInventoryMovement --> StockMovementService : "calls"
```

**Diagram sources**
- [StockMovementService.php:18-591](file://app/Services/StockMovementService.php#L18-L591)
- [ProductionOutputService.php:15-210](file://app/Services/ProductionOutputService.php#L15-L210)
- [InventoryMovement.php:33-234](file://app/Models/InventoryMovement.php#L33-L234)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:22-170](file://app/Models/ProductionBatch.php#L22-L170)
- [ItemComponent.php:19-86](file://app/Models/ItemComponent.php#L19-L86)
- [CreateInventoryMovement.php:14-157](file://app/Filament/Resources/InventoryMovements/Pages/CreateInventoryMovement.php#L14-L157)

**Section sources**
- [StockMovementService.php:18-591](file://app/Services/StockMovementService.php#L18-L591)
- [ProductionOutputService.php:15-210](file://app/Services/ProductionOutputService.php#L15-L210)
- [InventoryMovement.php:33-234](file://app/Models/InventoryMovement.php#L33-L234)
- [InventoryBalance.php:20-70](file://app/Models/InventoryBalance.php#L20-L70)
- [ProductionBatch.php:22-170](file://app/Models/ProductionBatch.php#L22-L170)
- [ItemComponent.php:19-86](file://app/Models/ItemComponent.php#L19-L86)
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
- Production output optimization: `ProductionOutputService` uses efficient queries for material previews and leverages existing stock movement infrastructure.
- Division settings caching: Effective production settings are retrieved efficiently with proper fallback handling.
- **New**: Conditional material consumption logic avoids unnecessary component calculations when `consume_components` is disabled.

Recommendations:
- Prefer `recordMany()` for recording multiple items to reduce transaction overhead.
- Use `transferMany()` for moving multiple SKUs to reduce transaction overhead.
- Use `updateBatch()` for bulk batch association changes instead of individual movement updates.
- Leverage quantity aggregation to handle duplicate item entries efficiently.
- Avoid mixing high-frequency reads and writes on the same item-warehouse pair without proper locking.
- Use background jobs for very large reconciliations or mass adjustments to keep request latency low.
- Utilize `ProductionOutputService` for complex production workflows to leverage built-in validation and preview capabilities.
- Cache production settings when dealing with frequent production output operations.
- **New**: Disable `consume_components` for production outputs where material consumption is handled separately to improve performance.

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
- Production output validation failure: Occurs when item lacks active composition or production settings are incomplete.
- Material shortage in production: Occurs when required materials have insufficient stock for production output.
- Division settings missing: Occurs when production settings are not configured for the selected division.
- **New**: `consume_components` field visibility issues: Occurs when the field is not displayed due to incorrect form state or external mode.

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
- Ensure items have active compositions and are stockable for production outputs.
- Configure production settings for divisions including material warehouse, output warehouse, and production batch.
- Verify material availability before submitting production outputs.
- Use material preview functionality to check stock requirements before submission.
- **New**: Check form state to ensure `consume_components` field is properly visible and configured for production input movements with production batches.

Operational tips:
- Use movement references and notes to trace the source of changes.
- Leverage transfer groups to coordinate deletion of paired movements.
- Inspect child movements under production outputs to understand material consumption.
- Use batch association updates for correcting organizational structure without affecting stock data.
- Utilize multi-item transactions for improved performance when processing multiple SKUs.
- Monitor validation error messages for detailed shortage information in bulk operations.
- Use `ProductionOutputService.materialPreview()` for real-time material availability checking.
- Configure division-specific production settings for organized production workflows.
- Monitor production output validation errors for configuration issues.
- **New**: Use the `consume_components` toggle to control automatic material consumption behavior based on operational requirements.

**Section sources**
- [StockMovementService.php:25-64](file://app/Services/StockMovementService.php#L25-L64)
- [StockMovementService.php:73-127](file://app/Services/StockMovementService.php#L73-L127)
- [StockMovementService.php:134-156](file://app/Services/StockMovementService.php#L134-L156)
- [StockMovementService.php:163-190](file://app/Services/StockMovementService.php#L163-L190)
- [StockMovementService.php:287-341](file://app/Services/StockMovementService.php#L287-L341)
- [StockMovementService.php:349-431](file://app/Services/StockMovementService.php#L349-L431)
- [StockMovementService.php:437-462](file://app/Services/StockMovementService.php#L437-L462)
- [StockMovementService.php:470-497](file://app/Services/StockMovementService.php#L470-L497)
- [ProductionOutputService.php:129-198](file://app/Services/ProductionOutputService.php#L129-L198)
- [StockMovementTest.php:66-80](file://tests/Feature/StockMovementTest.php#L66-L80)
- [StockMovementTest.php:224-271](file://tests/Feature/StockMovementTest.php#L224-L271)
- [StockMovementTest.php:345-394](file://tests/Feature/StockMovementTest.php#L345-L394)
- [ProductionOutputTest.php:181-253](file://tests/Feature/ProductionOutputTest.php#L181-L253)
- [InventoryMovementResource.php:272-286](file://app/Filament/Resources/InventoryMovements/InventoryMovementResource.php#L272-L286)

## Conclusion
`StockMovementService` provides robust, transactional inventory movement handling with clear validation rules and strong consistency guarantees. It supports:
- Simple movement recording with automatic balance updates
- Multi-item transaction recording with quantity aggregation and atomic validation
- Production output with configurable material consumption through the `consume_components` field
- Inter-warehouse transfers with paired movements and grouping
- Bulk transfers for efficiency
- Production batch association management without affecting stock quantities
- Safe deletion and reversal with protection against negative balances
- Integration with `ProductionOutputService` for sophisticated production output handling

The enhanced integration with the `consume_components` field significantly improves production workflow flexibility by allowing users to control whether production outputs automatically consume materials based on item components. When enabled, the service calculates required materials from item components and automatically deducts them from the batch's material warehouse. When disabled, production outputs are recorded without automatic material consumption, providing manual control over material tracking. Together with `InventoryMovement`, `InventoryBalance`, `ProductionBatch`, `ItemComponent`, `StockOpnameService`, `ProductionOutput`, `CreateInventoryMovement`, and the new form integration, the system ensures accurate, auditable, and reliable stock management across diverse operational scenarios with enhanced production output capabilities and flexible material consumption control.