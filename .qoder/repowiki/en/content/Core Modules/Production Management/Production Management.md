# Production Management

<cite>
**Referenced Files in This Document**
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [ProductionBatchItem.php](file://app/Models/ProductionBatchItem.php)
- [ProductionBatchMaterial.php](file://app/Models/ProductionBatchMaterial.php)
- [ProductionSetting.php](file://app/Models/ProductionSetting.php)
- [Division.php](file://app/Models/Division.php)
- [BomExplosionService.php](file://app/Services/BomExplosionService.php)
- [BatchProgressService.php](file://app/Services/BatchProgressService.php)
- [BatchRequirementService.php](file://app/Services/BatchRequirementService.php)
- [ProductionOutputService.php](file://app/Services/ProductionOutputService.php)
- [StockMovementService.php](file://app/Services/StockMovementService.php)
- [Item.php](file://app/Models/Item.php)
- [ItemComponent.php](file://app/Models/ItemComponent.php)
- [InventoryMovement.php](file://app/Models/InventoryMovement.php)
- [InventoryBalance.php](file://app/Models/InventoryBalance.php)
- [2026_11_17_000002_create_production_batches_table.php](file://database/migrations/2026_11_17_000002_create_production_batches_table.php)
- [2026_11_17_000003_create_production_batch_items_table.php](file://database/migrations/2026_11_17_000003_create_production_batch_items_table.php)
- [2026_11_17_000004_create_production_batch_materials_table.php](file://database/migrations/2026_11_17_000004_create_production_batch_materials_table.php)
- [2026_12_02_000003_create_production_settings_table.php](file://database/migrations/2026_12_02_000003_create_production_settings_table.php)
- [CreateProductionBatch.php](file://app/Filament/Resources/ProductionBatches/Pages/CreateProductionBatch.php)
- [EditProductionBatch.php](file://app/Filament/Resources/ProductionBatches/Pages/EditProductionBatch.php)
- [ViewProductionBatch.php](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php)
- [ItemsRelationManager.php](file://app/Filament/Resources/ProductionBatches/RelationManagers/ItemsRelationManager.php)
- [MaterialsRelationManager.php](file://app/Filament/Resources/ProductionBatches/RelationManagers/MaterialsRelationManager.php)
- [ProductionOutput.php](file://app/Filament/Pages/ProductionOutput.php)
- [ProductionOutputSummary.php](file://app/Filament/Pages/ProductionOutputSummary.php)
- [ProductionSettings.php](file://app/Filament/Pages/ProductionSettings.php)
</cite>

## Update Summary
**Changes Made**
- Added complete production output recording system with division-specific configuration capabilities
- Documented new ProductionSetting model and ProductionOutputService for multi-division manufacturing
- Updated architecture to include division-aware production workflows and batch assignment
- Added documentation for Production Output and Production Settings Filament pages
- Enhanced integration between production batches, divisions, and inventory management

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
This document explains the Production Management module, focusing on the end-to-end production batch lifecycle from creation to completion. The system now includes a complete production output recording capability with division-specific configuration, allowing different manufacturing divisions to have their own material warehouses, output warehouses, and production batch assignments. It covers material requirement planning and BOM explosion algorithms, the core data models, and the services that calculate requirements, track progress, record production outputs, and integrate with inventory management for automatic stock adjustments during production.

## Project Structure
The Production Management feature is implemented as a set of Eloquent models, domain services, Filament admin pages, and database migrations:

- Models define the production entities and their relationships to items, warehouses, users, divisions, and inventory movements.
- Services encapsulate business logic for BOM explosion, material requirement planning, production progress tracking, and production output recording.
- Filament resources provide UI workflows for creating batches, managing produced items, viewing material needs, starting and finishing batches, recording production outputs, and configuring division-specific settings.
- Migrations define the persistent schema for production batches, produced items, required materials, production settings, and division-specific configurations.

```mermaid
graph TB
subgraph "Domain Models"
PB["ProductionBatch"]
PBI["ProductionBatchItem"]
PBM["ProductionBatchMaterial"]
PS["ProductionSetting"]
DIV["Division"]
Item["Item"]
IC["ItemComponent"]
IM["InventoryMovement"]
IB["InventoryBalance"]
end
subgraph "Services"
BES["BomExplosionService"]
BRS["BatchRequirementService"]
BPS["BatchProgressService"]
POS["ProductionOutputService"]
SMS["StockMovementService"]
end
subgraph "Filament Pages"
CPB["CreateProductionBatch"]
EPB["EditProductionBatch"]
VPB["ViewProductionBatch"]
PO["ProductionOutput"]
POSUM["ProductionOutputSummary"]
PSPage["ProductionSettings"]
IRM["ItemsRelationManager"]
MRM["MaterialsRelationManager"]
end
PB --> PBI
PB --> PBM
PS --> DIV
PS --> PB
PBI --> Item
PBM --> Item
Item --> IC
PB --> IM
Item --> IB
CPB --> BRS
EPB --> BRS
VPB --> BRS
IRM --> BRS
MRM --> BRS
PO --> POS
POSUM --> POS
PSPage --> PS
POS --> SMS
BES --> PB
BES --> Item
BES --> IC
BES --> IB
BRS --> PB
BRS --> Item
BRS --> IC
BPS --> PB
BPS --> IM
```

**Diagram sources**
- [ProductionBatch.php:59-87](file://app/Models/ProductionBatch.php#L59-L87)
- [ProductionBatchItem.php:31-39](file://app/Models/ProductionBatchItem.php#L31-L39)
- [ProductionBatchMaterial.php:31-39](file://app/Models/ProductionBatchMaterial.php#L31-L39)
- [ProductionSetting.php:15-104](file://app/Models/ProductionSetting.php#L15-L104)
- [Division.php](file://app/Models/Division.php)
- [Item.php:136-144](file://app/Models/Item.php#L136-L144)
- [ItemComponent.php:36-44](file://app/Models/ItemComponent.php#L36-L44)
- [InventoryMovement.php:62-75](file://app/Models/InventoryMovement.php#L62-L75)
- [InventoryBalance.php:37-45](file://app/Models/InventoryBalance.php#L37-L45)
- [BomExplosionService.php:22-107](file://app/Services/BomExplosionService.php#L22-L107)
- [BatchRequirementService.php:14-59](file://app/Services/BatchRequirementService.php#L14-L59)
- [BatchProgressService.php:20-131](file://app/Services/BatchProgressService.php#L20-L131)
- [ProductionOutputService.php:15-206](file://app/Services/ProductionOutputService.php#L15-L206)
- [StockMovementService.php:18-200](file://app/Services/StockMovementService.php#L18-L200)
- [CreateProductionBatch.php:16-19](file://app/Filament/Resources/ProductionBatches/Pages/CreateProductionBatch.php#L16-L19)
- [EditProductionBatch.php:13-16](file://app/Filament/Resources/ProductionBatches/Pages/EditProductionBatch.php#L13-L16)
- [ViewProductionBatch.php:138-149](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php#L138-L149)
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [ProductionOutputSummary.php:23-192](file://app/Filament/Pages/ProductionOutputSummary.php#L23-L192)
- [ProductionSettings.php:23-239](file://app/Filament/Pages/ProductionSettings.php#L23-L239)
- [ItemsRelationManager.php:96-112](file://app/Filament/Resources/ProductionBatches/RelationManagers/ItemsRelationManager.php#L96-L112)
- [MaterialsRelationManager.php:85-98](file://app/Filament/Resources/ProductionBatches/RelationManagers/MaterialsRelationManager.php#L85-L98)

**Section sources**
- [ProductionBatch.php:12-87](file://app/Models/ProductionBatch.php#L12-L87)
- [ProductionBatchItem.php:11-39](file://app/Models/ProductionBatchItem.php#L11-L39)
- [ProductionBatchMaterial.php:11-39](file://app/Models/ProductionBatchMaterial.php#L11-L39)
- [ProductionSetting.php:9-104](file://app/Models/ProductionSetting.php#L9-L104)
- [BomExplosionService.php:11-157](file://app/Services/BomExplosionService.php#L11-L157)
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)
- [BatchRequirementService.php:8-60](file://app/Services/BatchRequirementService.php#L8-L60)
- [ProductionOutputService.php:15-206](file://app/Services/ProductionOutputService.php#L15-L206)
- [StockMovementService.php:18-200](file://app/Services/StockMovementService.php#L18-L200)
- [CreateProductionBatch.php:10-28](file://app/Filament/Resources/ProductionBatches/Pages/CreateProductionBatch.php#L10-L28)
- [EditProductionBatch.php:9-17](file://app/Filament/Resources/ProductionBatches/Pages/EditProductionBatch.php#L9-L17)
- [ViewProductionBatch.php:21-165](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php#L21-L165)
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [ProductionOutputSummary.php:23-192](file://app/Filament/Pages/ProductionOutputSummary.php#L23-L192)
- [ProductionSettings.php:23-239](file://app/Filament/Pages/ProductionSettings.php#L23-L239)
- [ItemsRelationManager.php:20-113](file://app/Filament/Resources/ProductionBatches/RelationManagers/ItemsRelationManager.php#L20-L113)
- [MaterialsRelationManager.php:15-102](file://app/Filament/Resources/ProductionBatches/RelationManagers/MaterialsRelationManager.php#L15-L102)

## Core Components
- ProductionBatch: Represents a production order with status, dates, warehouses, and links to produced items, required materials, and inventory movements.
- ProductionBatchItem: Records planned output quantities per item within a batch and derives actual output from inventory movements or balances.
- ProductionBatchMaterial: Stores calculated material requirements per item and tracks consumed quantities and shortages.
- ProductionSetting: Manages division-specific production configuration including material warehouse, output warehouse, and default production batch assignments.
- BomExplosionService: Recursively explodes BOMs to compute raw material requirements for a batch.
- BatchRequirementService: Calculates and persists material requirements based on active BOM components.
- BatchProgressService: Aggregates running batches, computes overall progress, and reports recent completions.
- ProductionOutputService: Handles production output recording with division-specific configuration and automatic material consumption.
- StockMovementService: Manages inventory movements including production output recording and component consumption.

Key responsibilities:
- Data modeling and relationships between batches, items, materials, divisions, and inventory.
- BOM explosion and raw material aggregation.
- Material requirement planning and persistence.
- Division-specific production configuration management.
- Production output recording with automatic stock adjustments.
- Progress calculation and reporting.
- UI-driven lifecycle actions (create, edit, start, finish, recalculate, record output).

**Section sources**
- [ProductionBatch.php:27-115](file://app/Models/ProductionBatch.php#L27-L115)
- [ProductionBatchItem.php:24-73](file://app/Models/ProductionBatchItem.php#L24-L73)
- [ProductionBatchMaterial.php:24-72](file://app/Models/ProductionBatchMaterial.php#L24-L72)
- [ProductionSetting.php:15-104](file://app/Models/ProductionSetting.php#L15-L104)
- [BomExplosionService.php:22-157](file://app/Services/BomExplosionService.php#L22-L157)
- [BatchRequirementService.php:14-59](file://app/Services/BatchRequirementService.php#L14-L59)
- [BatchProgressService.php:20-151](file://app/Services/BatchProgressService.php#L20-L151)
- [ProductionOutputService.php:15-206](file://app/Services/ProductionOutputService.php#L15-L206)
- [StockMovementService.php:18-200](file://app/Services/StockMovementService.php#L18-L200)

## Architecture Overview
The production workflow integrates UI actions, service logic, and inventory operations with division-specific configuration:

```mermaid
sequenceDiagram
participant Admin as "Admin User"
participant CreatePage as "CreateProductionBatch"
participant EditPage as "EditProductionBatch"
participant ViewPage as "ViewProductionBatch"
participant OutputPage as "ProductionOutput"
participant SettingsPage as "ProductionSettings"
participant ReqSvc as "BatchRequirementService"
participant OutputSvc as "ProductionOutputService"
participant BomSvc as "BomExplosionService"
participant ProgSvc as "BatchProgressService"
participant DB as "Database"
Admin->>CreatePage : "Create batch"
CreatePage->>ReqSvc : "recalculate(batch)"
ReqSvc->>DB : "Persist material requirements"
Admin->>EditPage : "Edit batch"
EditPage->>ReqSvc : "recalculate(batch)"
ReqSvc->>DB : "Update material requirements"
Admin->>ViewPage : "Open batch detail"
ViewPage->>ReqSvc : "recalculate(batch)"
ReqSvc->>DB : "Sync requirements"
Admin->>SettingsPage : "Configure division settings"
SettingsPage->>DB : "Save division-specific settings"
Admin->>OutputPage : "Record production output"
OutputPage->>OutputSvc : "record(division_id, item_id, quantity)"
OutputSvc->>DB : "Validate division settings"
OutputSvc->>DB : "Record production output & consume materials"
Admin->>ProgSvc : "Get progress summary"
ProgSvc->>DB : "Aggregate running batches and movements"
Admin->>BomSvc : "Compute raw materials"
BomSvc->>DB : "Read BOM and inventory balances"
```

**Diagram sources**
- [CreateProductionBatch.php:16-19](file://app/Filament/Resources/ProductionBatches/Pages/CreateProductionBatch.php#L16-L19)
- [EditProductionBatch.php:13-16](file://app/Filament/Resources/ProductionBatches/Pages/EditProductionBatch.php#L13-L16)
- [ViewProductionBatch.php:108-137](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php#L108-L137)
- [ViewProductionBatch.php:138-149](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php#L138-L149)
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionSettings.php:155-204](file://app/Filament/Pages/ProductionSettings.php#L155-L204)
- [BatchRequirementService.php:14-59](file://app/Services/BatchRequirementService.php#L14-L59)
- [ProductionOutputService.php:129-198](file://app/Services/ProductionOutputService.php#L129-L198)
- [BomExplosionService.php:22-107](file://app/Services/BomExplosionService.php#L22-L107)
- [BatchProgressService.php:20-131](file://app/Services/BatchProgressService.php#L20-L131)

## Detailed Component Analysis

### ProductionBatch Model
Responsibilities:
- Defines batch lifecycle statuses and labels.
- Relates to produced items, required materials, inventory movements, and warehouses.
- Computes total planned quantity and actual output by aggregating movements and item-level actuals.

```mermaid
classDiagram
class ProductionBatch {
+string batch_code
+string status
+date started_at
+date finished_at
+items()
+materials()
+movements()
+materialWarehouse()
+outputWarehouse()
+creator()
+getStatusLabelAttribute()
+getTotalPlannedQuantityAttribute()
+getActualOutputAttribute()
}
class ProductionBatchItem
class ProductionBatchMaterial
class InventoryMovement
class Warehouse
class User
ProductionBatch --> ProductionBatchItem : "hasMany"
ProductionBatch --> ProductionBatchMaterial : "hasMany"
ProductionBatch --> InventoryMovement : "hasMany"
ProductionBatch --> Warehouse : "belongsTo material_warehouse_id"
ProductionBatch --> Warehouse : "belongsTo output_warehouse_id"
ProductionBatch --> User : "belongsTo created_by"
```

**Diagram sources**
- [ProductionBatch.php:59-87](file://app/Models/ProductionBatch.php#L59-L87)
- [ProductionBatch.php:94-115](file://app/Models/ProductionBatch.php#L94-L115)

**Section sources**
- [ProductionBatch.php:27-115](file://app/Models/ProductionBatch.php#L27-L115)

### ProductionBatchItem Model
Responsibilities:
- Links a produced item to a batch with planned quantity.
- Derives actual output by prioritizing in-production movements, then output warehouse balance, then global balance.

```mermaid
classDiagram
class ProductionBatchItem {
+productionBatch()
+item()
+getActualQuantityAttribute()
}
class ProductionBatch
class Item
class InventoryMovement
class InventoryBalance
ProductionBatchItem --> ProductionBatch : "belongsTo"
ProductionBatchItem --> Item : "belongsTo"
ProductionBatchItem --> InventoryMovement : "reads"
ProductionBatchItem --> InventoryBalance : "reads"
```

**Diagram sources**
- [ProductionBatchItem.php:31-73](file://app/Models/ProductionBatchItem.php#L31-L73)

**Section sources**
- [ProductionBatchItem.php:24-73](file://app/Models/ProductionBatchItem.php#L24-L73)

### ProductionBatchMaterial Model
Responsibilities:
- Stores required quantity per material item for a batch.
- Tracks actual consumption via out-production movements.
- Computes stock on hand across warehouses and shortage quantity.

```mermaid
classDiagram
class ProductionBatchMaterial {
+productionBatch()
+item()
+getActualQuantityAttribute()
+getStockOnHandAttribute()
+getShortageQuantityAttribute()
}
class ProductionBatch
class Item
class InventoryMovement
class InventoryBalance
ProductionBatchMaterial --> ProductionBatch : "belongsTo"
ProductionBatchMaterial --> Item : "belongsTo"
ProductionBatchMaterial --> InventoryMovement : "reads"
ProductionBatchMaterial --> InventoryBalance : "reads"
```

**Diagram sources**
- [ProductionBatchMaterial.php:31-72](file://app/Models/ProductionBatchMaterial.php#L31-L72)

**Section sources**
- [ProductionBatchMaterial.php:24-72](file://app/Models/ProductionBatchMaterial.php#L24-L72)

### ProductionSetting Model
**Updated** New model for managing division-specific production configuration.

Responsibilities:
- Manages default and division-specific production settings including material warehouse, output warehouse, and production batch assignments.
- Provides methods to resolve effective settings for specific divisions with fallback to defaults.
- Supports bulk loading of settings for multiple divisions.

```mermaid
classDiagram
class ProductionSetting {
+int|null division_id
+int|null material_warehouse_id
+int|null output_warehouse_id
+string|null production_batch_id
+current()
+resolveFor(divisionId)
+forDivision(divisionId)
+mapByDivision()
+isConfigured()
+division()
+materialWarehouse()
+outputWarehouse()
+productionBatch()
}
class Division
class Warehouse
class ProductionBatch
ProductionSetting --> Division : "belongsTo"
ProductionSetting --> Warehouse : "belongsTo material_warehouse_id"
ProductionSetting --> Warehouse : "belongsTo output_warehouse_id"
ProductionSetting --> ProductionBatch : "belongsTo"
```

**Diagram sources**
- [ProductionSetting.php:15-104](file://app/Models/ProductionSetting.php#L15-L104)

**Section sources**
- [ProductionSetting.php:9-104](file://app/Models/ProductionSetting.php#L9-L104)

### ProductionOutputService
**Updated** New service for handling production output recording with division-specific configuration.

Purpose:
- Records production output while automatically consuming materials based on BOM composition.
- Resolves effective production settings per division with fallback to defaults.
- Validates that items have active BOM components before recording output.
- Integrates with StockMovementService for inventory updates.

Key methods:
- itemsWithCompositionQuery(): Returns items eligible for production output recording.
- effectiveSetting(divisionId): Resolves effective production settings for a division.
- materialPreview(item, quantity, materialWarehouseId): Shows material requirements preview.
- record(divisionId, itemId, quantity, occurredAt, note): Records production output and consumes materials.

```mermaid
flowchart TD
Start(["record(divisionId, itemId, quantity)"]) --> ValidateInput["Validate input parameters"]
ValidateInput --> LoadItem["Load item with components"]
LoadItem --> CheckComponents["Check for active components"]
CheckComponents --> ResolveSettings["Resolve effective settings for division"]
ResolveSettings --> ValidateSettings["Validate warehouse and batch settings"]
ValidateSettings --> RecordOutput["Record production output"]
RecordOutput --> ConsumeMaterials["Consume materials based on BOM"]
ConsumeMaterials --> ReturnResult["Return inventory movement"]
```

**Diagram sources**
- [ProductionOutputService.php:129-198](file://app/Services/ProductionOutputService.php#L129-L198)

**Section sources**
- [ProductionOutputService.php:15-206](file://app/Services/ProductionOutputService.php#L15-L206)

### BomExplosionService
Purpose:
- Recursively explodes BOMs to compute raw material requirements for a batch.
- Aggregates requirements per component item, considering planned quantities and component ratios.
- Joins with inventory balances to report on-hand and shortage quantities.

Algorithm overview:
- Load batch items and their BOM components.
- For each produced item, traverse its active components recursively.
- Accumulate required quantities per component item.
- Fetch inventory balances (optionally scoped to the batch's material warehouse).
- Compute shortage as max(required - on_hand, 0).

```mermaid
flowchart TD
Start(["rawMaterials(batch)"]) --> LoadBatch["Load batch items and components"]
LoadBatch --> IterateItems["Iterate batch items"]
IterateItems --> ExplodeChild["Explode child components recursively"]
ExplodeChild --> Aggregate["Aggregate requirements per item"]
Aggregate --> FetchStock["Fetch inventory balances"]
FetchStock --> ComputeShortage["Compute shortage_quantity"]
ComputeShortage --> ReturnResult["Return sorted results"]
```

**Diagram sources**
- [BomExplosionService.php:22-107](file://app/Services/BomExplosionService.php#L22-L107)
- [BomExplosionService.php:114-156](file://app/Services/BomExplosionService.php#L114-L156)

**Section sources**
- [BomExplosionService.php:11-157](file://app/Services/BomExplosionService.php#L11-L157)

### BatchRequirementService
Purpose:
- Calculates material requirements for a batch based on active BOM components.
- Persists requirements atomically, updating existing rows and removing obsolete ones.

Processing steps:
- Load batch items and their active components.
- Sum required quantities per component item.
- Within a transaction:
  - Update existing material records.
  - Create new material records.
  - Delete records no longer required.

```mermaid
flowchart TD
Start(["recalculate(batch)"]) --> LoadData["Load items and components"]
LoadData --> SumRequirements["Sum requirements per component_item_id"]
SumRequirements --> Transaction["Begin DB transaction"]
Transaction --> Upsert["Upsert existing/new requirements"]
Upsert --> Cleanup["Delete obsolete requirements"]
Cleanup --> Commit["Commit transaction"]
```

**Diagram sources**
- [BatchRequirementService.php:14-59](file://app/Services/BatchRequirementService.php#L14-L59)

**Section sources**
- [BatchRequirementService.php:8-60](file://app/Services/BatchRequirementService.php#L8-L60)

### BatchProgressService
Purpose:
- Provides summaries and lists for production progress.
- Computes running batch counts, planned vs actual quantities, and percentage progress.
- Reports recently completed batches.

Key methods:
- summary(): aggregates running batches and monthly completions.
- runningBatches(): returns top running batches with progress metrics.
- statusCounts(): returns counts per batch status.
- recentCompleted(): returns recent completed batches with progress metrics.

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
class ProductionBatch
class InventoryMovement
BatchProgressService --> ProductionBatch : "queries"
BatchProgressService --> InventoryMovement : "aggregates"
```

**Diagram sources**
- [BatchProgressService.php:20-151](file://app/Services/BatchProgressService.php#L20-L151)

**Section sources**
- [BatchProgressService.php:9-151](file://app/Services/BatchProgressService.php#L9-L151)

### Filament Integration Points
**Updated** Enhanced with new production output and settings pages.

- CreateProductionBatch: triggers requirement recalculation after creation.
- EditProductionBatch: triggers requirement recalculation after save.
- ViewProductionBatch: exposes actions to start, finish, and recalculate requirements; displays planned output, actual output, and material shortage counts.
- ItemsRelationManager: manages produced items and auto-recalculates requirements on create/edit/delete.
- MaterialsRelationManager: displays material requirements, actual consumption, variance, and shortage; supports manual recalculation.
- ProductionOutput: provides interface for recording production output with division-specific configuration and material preview.
- ProductionOutputSummary: displays production output records grouped by division with filtering and summarization.
- ProductionSettings: manages default and division-specific production configuration including warehouses and batch assignments.

```mermaid
sequenceDiagram
participant Admin as "Admin User"
participant IRM as "ItemsRelationManager"
participant MRM as "MaterialsRelationManager"
participant PO as "ProductionOutput"
participant PS as "ProductionSettings"
participant ReqSvc as "BatchRequirementService"
participant OutputSvc as "ProductionOutputService"
Admin->>IRM : "Add/Edit/Delete item"
IRM->>ReqSvc : "recalculate(owner.batch)"
Admin->>MRM : "Click recalculate"
MRM->>ReqSvc : "recalculate(owner.batch)"
Admin->>PS : "Configure division settings"
PS->>DB : "Save production settings"
Admin->>PO : "Record production output"
PO->>OutputSvc : "record(division_id, item_id, quantity)"
OutputSvc->>DB : "Record output & consume materials"
```

**Diagram sources**
- [ItemsRelationManager.php:96-112](file://app/Filament/Resources/ProductionBatches/RelationManagers/ItemsRelationManager.php#L96-L112)
- [MaterialsRelationManager.php:85-98](file://app/Filament/Resources/ProductionBatches/RelationManagers/MaterialsRelationManager.php#L85-L98)
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionSettings.php:155-204](file://app/Filament/Pages/ProductionSettings.php#L155-L204)

**Section sources**
- [CreateProductionBatch.php:16-19](file://app/Filament/Resources/ProductionBatches/Pages/CreateProductionBatch.php#L16-L19)
- [EditProductionBatch.php:13-16](file://app/Filament/Resources/ProductionBatches/Pages/EditProductionBatch.php#L13-L16)
- [ViewProductionBatch.php:97-165](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php#L97-L165)
- [ItemsRelationManager.php:20-113](file://app/Filament/Resources/ProductionBatches/RelationManagers/ItemsRelationManager.php#L20-L113)
- [MaterialsRelationManager.php:15-102](file://app/Filament/Resources/ProductionBatches/RelationManagers/MaterialsRelationManager.php#L15-L102)
- [ProductionOutput.php:28-323](file://app/Filament/Pages/ProductionOutput.php#L28-L323)
- [ProductionOutputSummary.php:23-192](file://app/Filament/Pages/ProductionOutputSummary.php#L23-L192)
- [ProductionSettings.php:23-239](file://app/Filament/Pages/ProductionSettings.php#L23-L239)

## Dependency Analysis
**Updated** Enhanced dependency structure with new production output and settings components.

The module exhibits clear separation of concerns:
- Models encapsulate entity relationships and derived attributes.
- Services encapsulate domain logic for BOM explosion, requirement planning, progress tracking, and production output recording.
- Filament pages orchestrate user interactions and invoke services.

```mermaid
graph LR
CPB["CreateProductionBatch"] --> BRS["BatchRequirementService"]
EPB["EditProductionBatch"] --> BRS
VPB["ViewProductionBatch"] --> BRS
IRM["ItemsRelationManager"] --> BRS
MRM["MaterialsRelationManager"] --> BRS
PO["ProductionOutput"] --> POS["ProductionOutputService"]
PS["ProductionSettings"] --> PSModel["ProductionSetting"]
POS --> SMS["StockMovementService"]
BRS --> PB["ProductionBatch"]
BRS --> Item["Item"]
BRS --> IC["ItemComponent"]
BES["BomExplosionService"] --> PB
BES --> Item
BES --> IC
BES --> IB["InventoryBalance"]
BPS["BatchProgressService"] --> PB
BPS --> IM["InventoryMovement"]
```

**Diagram sources**
- [CreateProductionBatch.php:16-19](file://app/Filament/Resources/ProductionBatches/Pages/CreateProductionBatch.php#L16-L19)
- [EditProductionBatch.php:13-16](file://app/Filament/Resources/ProductionBatches/Pages/EditProductionBatch.php#L13-L16)
- [ViewProductionBatch.php:138-149](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php#L138-L149)
- [ItemsRelationManager.php:96-112](file://app/Filament/Resources/ProductionBatches/RelationManagers/ItemsRelationManager.php#L96-L112)
- [MaterialsRelationManager.php:85-98](file://app/Filament/Resources/ProductionBatches/RelationManagers/MaterialsRelationManager.php#L85-L98)
- [ProductionOutput.php:144-175](file://app/Filament/Pages/ProductionOutput.php#L144-L175)
- [ProductionSettings.php:155-204](file://app/Filament/Pages/ProductionSettings.php#L155-L204)
- [BatchRequirementService.php:14-59](file://app/Services/BatchRequirementService.php#L14-L59)
- [ProductionOutputService.php:15-206](file://app/Services/ProductionOutputService.php#L15-L206)
- [BomExplosionService.php:22-107](file://app/Services/BomExplosionService.php#L22-L107)
- [BatchProgressService.php:20-131](file://app/Services/BatchProgressService.php#L20-L131)

**Section sources**
- [BatchRequirementService.php:14-59](file://app/Services/BatchRequirementService.php#L14-L59)
- [ProductionOutputService.php:15-206](file://app/Services/ProductionOutputService.php#L15-L206)
- [BomExplosionService.php:22-157](file://app/Services/BomExplosionService.php#L22-L157)
- [BatchProgressService.php:20-151](file://app/Services/BatchProgressService.php#L20-L151)

## Performance Considerations
**Updated** Enhanced considerations for production output recording and division-specific queries.

- BatchRequirementService uses a single database transaction to upsert and delete material requirements, reducing round-trips and ensuring consistency.
- BomExplosionService preloads active components grouped by parent item to minimize repeated queries during recursive explosion.
- BatchProgressService leverages Eloquent aggregate functions (withSum) to compute planned and actual quantities efficiently.
- Inventory queries are filtered by warehouse when applicable to reduce result sets.
- ProductionOutputService resolves effective settings per division with efficient fallback to defaults.
- ProductionSettings page loads all settings in a single query for bulk processing.

Recommendations:
- Cache frequently accessed BOM structures if BOM depth or breadth grows significantly.
- Consider indexing foreign keys and commonly filtered columns (e.g., production_batch_id, item_id, type, division_id) to optimize movement and balance queries.
- Use eager loading judiciously in list views to avoid N+1 queries.
- Implement pagination for large production output datasets in summary views.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
**Updated** Enhanced troubleshooting for production output recording and division-specific configuration.

Common issues and resolutions:
- Material requirements not updated:
  - Ensure BOM components are defined and marked active.
  - Trigger recalculation via the "Recalculate" action in the view page or relation managers.
- Shortage quantity shows incorrect values:
  - Verify inventory balances exist for the material warehouse.
  - Confirm that out-production movements are recorded against the correct batch and item.
- Actual output not reflected:
  - Check that in-production movements are recorded for the batch and item.
  - If using output warehouse balance fallback, ensure the output warehouse is set and has stock.
- Production output recording fails:
  - Ensure division-specific production settings are configured (material warehouse, output warehouse, and batch).
  - Verify that the selected item has active BOM components.
  - Check that the division exists and is active.
- Division settings not applied:
  - Verify that division-specific overrides are properly saved.
  - Check that the division has stockable items associated with it.

Operational checks:
- Validate batch status transitions: draft → running → completed.
- Confirm that started_at and finished_at are populated appropriately.
- Review movement types: TYPE_IN_PRODUCTION for output, TYPE_OUT_PRODUCTION for material consumption.
- Verify division-specific settings are correctly resolved with proper fallback to defaults.

**Section sources**
- [ViewProductionBatch.php:108-137](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php#L108-L137)
- [ViewProductionBatch.php:138-149](file://app/Filament/Resources/ProductionBatches/Pages/ViewProductionBatch.php#L138-L149)
- [ProductionBatchMaterial.php:41-72](file://app/Models/ProductionBatchMaterial.php#L41-L72)
- [ProductionBatchItem.php:41-73](file://app/Models/ProductionBatchItem.php#L41-L73)
- [InventoryMovement.php:33-49](file://app/Models/InventoryMovement.php#L33-L49)
- [ProductionOutputService.php:129-198](file://app/Services/ProductionOutputService.php#L129-L198)
- [ProductionSettings.php:211-225](file://app/Filament/Pages/ProductionSettings.php#L211-L225)

## Conclusion
**Updated** Enhanced conclusion reflecting the new production output recording capabilities.

The Production Management module provides a robust framework for managing production batches, calculating material requirements through BOM explosion, tracking production progress, and recording production outputs with division-specific configuration. The new production output recording system allows different manufacturing divisions to operate independently with their own material warehouses, output warehouses, and production batch assignments. The integration with inventory management ensures accurate stock adjustments during production, automatically consuming materials based on BOM composition. The Filament interface streamlines operational tasks such as creating batches, managing produced items, viewing material needs, controlling batch lifecycle states, recording production outputs, and configuring division-specific settings. By following the documented workflows and leveraging the provided services, teams can maintain reliable production planning and execution across multiple manufacturing divisions.