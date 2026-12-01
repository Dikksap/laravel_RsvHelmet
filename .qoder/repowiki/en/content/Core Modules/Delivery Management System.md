# Delivery Management System

<cite>
**Referenced Files in This Document**
- [README.md](file://README.md)
- [Delivery.php](file://app/Models/Delivery.php)
- [DeliveryLine.php](file://app/Models/DeliveryLine.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [DeliveryService.php](file://app/Services/DeliveryService.php)
- [DeliveryResource.php](file://app/Filament/Resources/Deliveries/DeliveryResource.php)
- [CreateDelivery.php](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php)
- [ListDeliveries.php](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php)
- [ViewDelivery.php](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php)
- [LinesRelationManager.php](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php)
- [MovementsRelationManager.php](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php)
- [DeliveryPdfController.php](file://app/Http/Controllers/DeliveryPdfController.php)
- [web.php](file://routes/web.php)
- [2026_11_27_000001_create_deliveries_table.php](file://database/migrations/2026_11_27_000001_create_deliveries_table.php)
- [2026_11_27_000002_create_delivery_lines_table.php](file://database/migrations/2026_11_27_000002_create_delivery_lines_table.php)
- [2026_11_30_000002_add_production_batch_id_to_deliveries_table.php](file://database/migrations/2026_11_30_000002_add_production_batch_id_to_deliveries_table.php)
</cite>

## Update Summary
**Changes Made**
- Added production batch integration with foreign key relationships
- Updated delivery creation and management to support batch assignment
- Enhanced Filament admin interface with selectable batch options
- Added validation methods for production batch selection
- Integrated batch tracking throughout the delivery lifecycle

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
This document describes the Delivery Management System within the RSV Helmet application. It focuses on how deliveries are created, managed, shipped, and cancelled, and how shipping affects inventory balances through stock movement records. The system is implemented as a Laravel 13 application with a Filament admin panel for user interactions, Eloquent models for data access, and dedicated services for business logic.

The delivery workflow supports:
- Creating draft deliveries with warehouse, recipient, date, notes, and optional production batch assignment.
- Adding line items (items and quantities) only while the delivery is in draft status.
- Shipping a delivery after validating stock availability, which records outbound stock movements and transitions the delivery to shipped.
- Cancelling a delivery from either draft or shipped state; cancellation of shipped deliveries reverses previously recorded stock movements.
- Printing a delivery note PDF for shipped deliveries.
- Assigning production batches to track inventory movements against specific production runs.

## Project Structure
The delivery feature spans several layers:
- Database schema defines deliveries, delivery lines, and their relationship to production batches.
- Eloquent models represent entities and relationships including production batch associations.
- A service encapsulates business rules for creating, shipping, cancelling, and managing production batch assignments.
- Filament resources and pages provide the admin UI for listing, creating, viewing, editing lines, performing actions like ship and cancel, and assigning production batches.
- A controller generates the delivery note PDF for shipped deliveries.

```mermaid
graph TB
subgraph "Admin Panel"
DR["DeliveryResource"]
CD["CreateDelivery Page"]
LD["ListDeliveries Page"]
VD["ViewDelivery Page"]
LRM["LinesRelationManager"]
MR["MovementsRelationManager"]
end
subgraph "Application"
DS["DeliveryService"]
DModel["Delivery Model"]
DLModel["DeliveryLine Model"]
PBModel["ProductionBatch Model"]
PMC["DeliveryPdfController"]
end
subgraph "Data"
DBD["deliveries table"]
DBDL["delivery_lines table"]
DBPB["production_batches table"]
end
DR --> CD
DR --> LD
DR --> VD
VD --> DS
CD --> DS
LRM --> DLModel
MR --> DModel
DS --> DModel
DS --> DLModel
DS --> PBModel
PMC --> DModel
DModel --> DBD
DLModel --> DBDL
DModel --> PBModel
PBModel --> DBPB
```

**Diagram sources**
- [DeliveryResource.php:30-236](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L236)
- [CreateDelivery.php:11-36](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L11-L36)
- [ListDeliveries.php:9-19](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php#L9-L19)
- [ViewDelivery.php:21-222](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L21-L222)
- [LinesRelationManager.php:26-190](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L190)
- [MovementsRelationManager.php:10-56](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L56)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [Delivery.php:26-125](file://app/Models/Delivery.php#L26-L125)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)
- [ProductionBatch.php:24-170](file://app/Models/ProductionBatch.php#L24-L170)
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)
- [2026_11_27_000001_create_deliveries_table.php:12-42](file://database/migrations/2026_11_27_000001_create_deliveries_table.php#L12-L42)
- [2026_11_27_000002_create_delivery_lines_table.php:12-28](file://database/migrations/2026_11_27_000002_create_delivery_lines_table.php#L12-L28)
- [2026_11_30_000002_add_production_batch_id_to_deliveries_table.php:12-33](file://database/migrations/2026_11_30_000002_add_production_batch_id_to_deliveries_table.php#L12-L33)

**Section sources**
- [README.md:1-115](file://README.md#L1-L115)

## Core Components
- Delivery model: Represents a delivery document with status lifecycle (draft, shipped, cancelled), timestamps, audit fields, and optional production batch association. It auto-generates a unique code upon creation and provides helper methods for status checks and label formatting.
- DeliveryLine model: Represents each item line in a delivery, including quantity and optional notes. It formats quantities using localized number formatting.
- ProductionBatch model: Represents production runs with status lifecycle (draft, running, completed, cancelled), timestamps, and validation methods for selectable options. It provides static methods for batch selection and validation.
- DeliveryService: Encapsulates business logic for creating, shipping, cancelling, and updating production batch assignments for deliveries. It enforces validation rules, performs stock checks, records inventory movements, and updates delivery status atomically within database transactions.
- Filament DeliveryResource: Defines the admin resource configuration, including form fields with production batch selection, table columns showing batch information, filters, record actions, relation managers, and navigation metadata.
- CreateDelivery page: Creates a new delivery via DeliveryService with optional production batch assignment and redirects to the view page.
- ListDeliveries page: Provides an infinite-scroll list with a header action to create deliveries.
- ViewDelivery page: Displays delivery details, allows editing notes, printing the delivery note, shipping, cancelling deliveries, and assigning production batches with confirmation dialogs and notifications.
- LinesRelationManager: Manages delivery lines, allowing adding, editing, and deleting lines only when the parent delivery is in draft. It shows available stock per item and restricts selection to stockable items with positive balance at the selected warehouse.
- MovementsRelationManager: Shows outbound stock movements generated when a delivery is shipped, including production batch tracking.
- DeliveryPdfController: Generates a PDF delivery note for shipped deliveries by loading a Blade view and streaming the result.

**Updated** Added production batch integration with selectable options, validation methods, and Filament admin interface enhancements for batch assignment.

**Section sources**
- [Delivery.php:26-125](file://app/Models/Delivery.php#L26-L125)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)
- [ProductionBatch.php:24-170](file://app/Models/ProductionBatch.php#L24-L170)
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [DeliveryResource.php:30-236](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L236)
- [CreateDelivery.php:11-36](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L11-L36)
- [ListDeliveries.php:9-19](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php#L9-L19)
- [ViewDelivery.php:21-222](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L21-L222)
- [LinesRelationManager.php:26-190](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L190)
- [MovementsRelationManager.php:10-56](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L56)
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)

## Architecture Overview
The delivery management system follows a layered architecture with production batch integration:
- Presentation layer: Filament resources and pages render forms, tables, and actions including production batch selection interfaces.
- Application layer: DeliveryService orchestrates business operations, validates inputs, coordinates with inventory systems, and manages production batch assignments.
- Domain layer: Eloquent models define entities and relationships including production batch associations.
- Data layer: Migrations define persistent storage structures with foreign key constraints to production batches.

```mermaid
sequenceDiagram
participant Admin as "Admin User"
participant UI as "Filament Pages"
participant Service as "DeliveryService"
participant Models as "Delivery / DeliveryLine / ProductionBatch"
participant Inventory as "StockMovementService"
participant DB as "Database"
Admin->>UI : Create delivery with batch
UI->>Service : create(attributes with production_batch_id)
Service->>DB : Begin transaction
Service->>DB : Validate production batch
Service->>DB : Insert delivery (status=draft, production_batch_id)
DB-->>Service : Delivery persisted
Service-->>UI : Return Delivery
Admin->>UI : Add lines (draft only)
UI->>Models : Persist DeliveryLine entries
Admin->>UI : Ship delivery
UI->>Service : ship(delivery)
Service->>DB : Lock delivery row
Service->>DB : Load lines with item
Service->>Inventory : Record outbound movements per line (with production_batch_id)
Inventory->>DB : Update inventory balances
Service->>DB : Update delivery status=shipped
DB-->>Service : Confirmed
Service-->>UI : Shipped delivery
Admin->>UI : Cancel delivery
UI->>Service : cancel(delivery)
Service->>DB : Lock delivery row
alt Already shipped
Service->>Inventory : Delete movements (reverse)
Inventory->>DB : Restore inventory balances
end
Service->>DB : Update delivery status=cancelled
DB-->>Service : Confirmed
Service-->>UI : Cancelled delivery
```

**Updated** Added production batch validation and assignment flow in the sequence diagram.

**Diagram sources**
- [CreateDelivery.php:17-36](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L17-L36)
- [ViewDelivery.php:107-145](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L107-L145)
- [DeliveryService.php:23-145](file://app/Services/DeliveryService.php#L23-L145)
- [Delivery.php:75-78](file://app/Models/Delivery.php#L75-L78)
- [DeliveryLine.php:33-41](file://app/Models/DeliveryLine.php#L33-L41)
- [ProductionBatch.php:71-115](file://app/Models/ProductionBatch.php#L71-L115)

## Detailed Component Analysis

### Delivery Model
- Responsibilities:
  - Define fillable attributes and casts for dates and datetimes, including production_batch_id.
  - Auto-generate a unique delivery code on creation.
  - Provide status constants and helper methods for checking current status.
  - Expose relationships to warehouse, production batch, lines, movements, creator, shipper, and canceller.
- Key behaviors:
  - Status options mapping for UI labels.
  - Label accessor for friendly status display.
  - Foreign key relationship to production batches with nullable constraint.

```mermaid
classDiagram
class Delivery {
+string code
+string status
+date delivery_date
+datetime shipped_at
+datetime cancelled_at
+isDraft() bool
+isShipped() bool
+isCancelled() bool
+getStatusLabelAttribute() string
+warehouse() BelongsTo
+productionBatch() BelongsTo
+lines() HasMany
+movements() HasMany
+creator() BelongsTo
+shipper() BelongsTo
+canceller() BelongsTo
}
class DeliveryLine {
+decimal quantity
+formattedQuantity() string
+delivery() BelongsTo
+item() BelongsTo
}
class ProductionBatch {
+string batch_code
+string status
+selectableOptions() array
+validateSelectable() string
+items() HasMany
+materials() HasMany
+movements() HasMany
}
Delivery "1" --> "many" DeliveryLine : "has many"
Delivery "1" --> "0..1" ProductionBatch : "belongs to"
```

**Updated** Added production batch relationship and class definition.

**Diagram sources**
- [Delivery.php:26-125](file://app/Models/Delivery.php#L26-L125)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)
- [ProductionBatch.php:24-170](file://app/Models/ProductionBatch.php#L24-L170)

**Section sources**
- [Delivery.php:26-125](file://app/Models/Delivery.php#L26-L125)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)

### ProductionBatch Model
- Responsibilities:
  - Represent production runs with status lifecycle (draft, running, completed, cancelled).
  - Provide selectable options for forms excluding cancelled batches.
  - Validate batch selection ensuring batches exist and are not cancelled.
  - Track materials, items, and inventory movements associated with the batch.
- Key behaviors:
  - Status options mapping for UI labels.
  - Static method `selectableOptions()` returns available batches for form selection.
  - Static method `validateSelectable()` ensures batch validity and throws validation exceptions for invalid selections.
  - Relationships to materials, items, movements, warehouses, and creator.

**New Section** Added production batch model analysis with validation and selection capabilities.

**Section sources**
- [ProductionBatch.php:24-170](file://app/Models/ProductionBatch.php#L24-L170)

### DeliveryService
- Responsibilities:
  - Create a new delivery as draft with required attributes and optional production batch assignment.
  - Ship a delivery by validating status, ensuring at least one line, validating positive quantities, checking stock availability, recording outbound movements with production batch tracking, and updating status to shipped.
  - Update production batch assignment for deliveries still in draft status.
  - Cancel a delivery from draft or shipped states; if already shipped, reverse stock movements before marking as cancelled.
- Validation and error handling:
  - Throws validation exceptions for invalid states, missing lines, non-positive quantities, insufficient stock, and invalid production batch selections.
  - Uses database transactions and row-level locking to ensure consistency.
- Integration points:
  - Uses StockMovementService to record and delete inventory movements with production batch tracking.
  - Relies on Item model for labeling shortages and lines.
  - Integrates with ProductionBatch model for validation and selection.

```mermaid
flowchart TD
Start([Function Entry]) --> ValidateState["Validate delivery state"]
ValidateState --> StateValid{"State valid?"}
StateValid --> |No| ThrowError["Throw ValidationException"]
StateValid --> |Yes| LoadLines["Load lines with items"]
LoadLines --> HasLines{"At least one line?"}
HasLines --> |No| ThrowLinesError["Throw ValidationException"]
HasLines --> |Yes| CheckQuantities["Validate positive quantities"]
CheckQuantities --> QuantitiesOk{"All quantities > 0?"}
QuantitiesOk --> |No| ThrowQtyError["Throw ValidationException"]
QuantitiesOk --> |Yes| CheckStock["Check stock availability per item"]
CheckStock --> StockOk{"Sufficient stock?"}
StockOk --> |No| ThrowStockError["Throw ValidationException"]
StockOk --> |Yes| RecordMovements["Record outbound movements with production_batch_id"]
RecordMovements --> UpdateStatus["Update status to shipped/cancelled"]
UpdateStatus --> End([Function Exit])
```

**Updated** Added production batch tracking in movement recording and validation flow.

**Diagram sources**
- [DeliveryService.php:39-145](file://app/Services/DeliveryService.php#L39-L145)

**Section sources**
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)

### Filament DeliveryResource
- Responsibilities:
  - Configure navigation group, labels, icons, and badge showing pending draft count.
  - Define form fields for warehouse, production batch selection, recipient, delivery date, and notes.
  - Define table columns, filters, and record actions including print delivery note, delete draft, and show batch information.
  - Register relation managers for lines and movements.
  - Map routes for index, create, and view pages.
- Production batch integration:
  - Form includes selectable production batch field with validation.
  - Table displays batch code for each delivery.
  - Filters support filtering by production batch.

```mermaid
classDiagram
class DeliveryResource {
+form(Schema) Schema
+table(Table) Table
+statusColor(status) string
+getRelations() array
+getPages() array
+getNavigationBadge() string
}
class LinesRelationManager
class MovementsRelationManager
DeliveryResource --> LinesRelationManager : "uses"
DeliveryResource --> MovementsRelationManager : "uses"
```

**Updated** Added production batch form field and table column integration.

**Diagram sources**
- [DeliveryResource.php:30-236](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L236)
- [LinesRelationManager.php:26-190](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L190)
- [MovementsRelationManager.php:10-56](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L56)

**Section sources**
- [DeliveryResource.php:30-236](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L236)

### CreateDelivery Page
- Responsibilities:
  - Delegate creation to DeliveryService with validated form data including production batch assignment.
  - Redirect to the view page after successful creation.

**Updated** Added production batch parameter handling in delivery creation.

**Section sources**
- [CreateDelivery.php:11-36](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L11-L36)

### ViewDelivery Page
- Responsibilities:
  - Display delivery information including production batch assignment and allow editing notes.
  - Provide actions to print delivery note, ship, cancel deliveries, and assign production batches with confirmation dialogs and notifications.
  - Handle validation exceptions gracefully and show user-friendly messages.
- Production batch management:
  - Shows assigned production batch in delivery details.
  - Provides modal dialog for assigning/changing production batches during draft status.
  - Validates batch selection using ProductionBatch::selectableOptions().

```mermaid
sequenceDiagram
participant Admin as "Admin User"
participant View as "ViewDelivery Page"
participant Service as "DeliveryService"
participant Batch as "ProductionBatch"
Admin->>View : Click "Set Batch"
View->>Batch : Get selectable options
Batch-->>View : Available batches
Admin->>View : Select batch and submit
View->>Service : updateBatch(delivery, batch_id)
alt Success
Service-->>View : Updated delivery
View-->>Admin : Success notification
else Validation error
Service-->>View : ValidationException
View-->>Admin : Error notification
end
```

**Updated** Added production batch assignment workflow in the sequence diagram.

**Diagram sources**
- [ViewDelivery.php:107-145](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L107-L145)
- [DeliveryService.php:127-145](file://app/Services/DeliveryService.php#L127-L145)
- [ProductionBatch.php:71-115](file://app/Models/ProductionBatch.php#L71-L115)

**Section sources**
- [ViewDelivery.php:21-222](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L21-L222)

### LinesRelationManager
- Responsibilities:
  - Manage delivery lines with add/edit/delete actions restricted to draft deliveries.
  - Show available stock per item and restrict item selection to stockable items with positive balance at the selected warehouse.
  - Use InfiniteSelect for efficient item search and pagination.

```mermaid
flowchart TD
Start([Open Lines Manager]) --> OwnerIsDraft{"Owner delivery is draft?"}
OwnerIsDraft --> |No| DisableActions["Disable add/edit/delete"]
OwnerIsDraft --> |Yes| ShowTable["Show table with available stock"]
ShowTable --> AddItem["Add item via InfiniteSelect"]
AddItem --> ValidateQty["Validate quantity > 0"]
ValidateQty --> SaveLine["Save line"]
SaveLine --> Refresh["Refresh table"]
```

**Diagram sources**
- [LinesRelationManager.php:71-151](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L71-L151)
- [LinesRelationManager.php:167-189](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L167-L189)

**Section sources**
- [LinesRelationManager.php:26-190](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L190)

### MovementsRelationManager
- Responsibilities:
  - Display outbound stock movements associated with a delivery.
  - Format movement types and colors based on incoming/outgoing classification.
  - Show production batch tracking information for movements.

**Updated** Added production batch tracking information display.

**Section sources**
- [MovementsRelationManager.php:10-56](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L56)

### DeliveryPdfController
- Responsibilities:
  - Generate a PDF delivery note for shipped deliveries.
  - Load necessary relationships and stream the PDF with a filename derived from the delivery code.

**Section sources**
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)

## Dependency Analysis
The delivery feature has clear dependencies across layers with production batch integration:
- Filament pages depend on DeliveryService for business operations and ProductionBatch for batch selection.
- DeliveryService depends on Delivery and DeliveryLine models, integrates with StockMovementService for inventory changes, and uses ProductionBatch for validation.
- Filament resources depend on relation managers for managing related data.
- PDF generation depends on the Delivery model and its relationships.

```mermaid
graph LR
CD["CreateDelivery"] --> DS["DeliveryService"]
VD["ViewDelivery"] --> DS
DR["DeliveryResource"] --> LRM["LinesRelationManager"]
DR --> MR["MovementsRelationManager"]
DS --> DM["Delivery Model"]
DS --> DLM["DeliveryLine Model"]
DS --> PB["ProductionBatch Model"]
DS --> SMS["StockMovementService"]
PMC["DeliveryPdfController"] --> DM
```

**Updated** Added ProductionBatch dependency in the dependency graph.

**Diagram sources**
- [CreateDelivery.php:17-36](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L17-L36)
- [ViewDelivery.php:107-145](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L107-L145)
- [DeliveryResource.php:219-236](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L219-L236)
- [DeliveryService.php:95-145](file://app/Services/DeliveryService.php#L95-L145)
- [DeliveryPdfController.php:15-19](file://app/Http/Controllers/DeliveryPdfController.php#L15-L19)

**Section sources**
- [DeliveryService.php:16-192](file://app/Services/DeliveryService.php#L16-L192)
- [DeliveryResource.php:30-236](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L236)

## Performance Considerations
- Use of database transactions and row-level locking ensures data integrity during critical operations like shipping, cancellation, and production batch updates.
- Loading relationships efficiently (e.g., withCount for lines, eager loading for PDF generation) reduces N+1 queries.
- Infinite scrolling and paginated lists improve UI responsiveness for large datasets.
- Caching balances within relation managers avoids repeated queries for available stock.
- Production batch validation uses optimized queries to filter out cancelled batches and provide fast selection options.

**Updated** Added performance consideration for production batch validation optimization.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Cannot ship a delivery:
  - Ensure the delivery is in draft status.
  - Add at least one line with positive quantities.
  - Verify sufficient stock at the selected warehouse.
- Cannot cancel a delivery:
  - Only draft or shipped deliveries can be cancelled.
  - If shipped, cancellation will reverse stock movements; ensure no conflicting operations are running concurrently.
- Cannot assign production batch:
  - Only deliveries in draft status can have their production batch changed.
  - Ensure the selected batch exists and is not cancelled.
  - Use the selectable options provided by ProductionBatch::selectableOptions().
- PDF not available:
  - Only shipped deliveries can generate a delivery note PDF.
  - Ensure relationships (warehouse, lines.item.baseUom, shipper, creator, productionBatch) are loaded.

**Updated** Added troubleshooting guidance for production batch assignment issues.

**Section sources**
- [DeliveryService.php:43-145](file://app/Services/DeliveryService.php#L43-L145)
- [DeliveryService.php:150-178](file://app/Services/DeliveryService.php#L150-L178)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [ProductionBatch.php:71-115](file://app/Models/ProductionBatch.php#L71-L115)

## Conclusion
The Delivery Management System provides a robust workflow for managing outbound deliveries, integrating closely with inventory management to maintain accurate stock levels. The addition of production batch integration enables detailed tracking of inventory movements against specific production runs, enhancing traceability and reporting capabilities. The separation of concerns between UI, business logic, and data layers ensures clarity and maintainability. Filament's admin interface offers a comprehensive set of tools for users to manage deliveries effectively, including production batch assignment, while the service layer guarantees data consistency and correctness through transactions and validations.

**Updated** Added conclusion reflecting the production batch integration enhancements.

[No sources needed since this section summarizes without analyzing specific files]