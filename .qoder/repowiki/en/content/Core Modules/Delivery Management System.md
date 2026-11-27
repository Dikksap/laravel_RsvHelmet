# Delivery Management System

<cite>
**Referenced Files in This Document**
- [README.md](file://README.md)
- [Delivery.php](file://app/Models/Delivery.php)
- [DeliveryLine.php](file://app/Models/DeliveryLine.php)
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
</cite>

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
- Creating draft deliveries with warehouse, recipient, date, and notes.
- Adding line items (items and quantities) only while the delivery is in draft status.
- Shipping a delivery after validating stock availability, which records outbound stock movements and transitions the delivery to shipped.
- Cancelling a delivery from either draft or shipped state; cancellation of shipped deliveries reverses previously recorded stock movements.
- Printing a delivery note PDF for shipped deliveries.

## Project Structure
The delivery feature spans several layers:
- Database schema defines deliveries and delivery lines.
- Eloquent models represent entities and relationships.
- A service encapsulates business rules for creating, shipping, and cancelling deliveries.
- Filament resources and pages provide the admin UI for listing, creating, viewing, editing lines, and performing actions like ship and cancel.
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
PMC["DeliveryPdfController"]
end
subgraph "Data"
DBD["deliveries table"]
DBDL["delivery_lines table"]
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
PMC --> DModel
DModel --> DBD
DLModel --> DBDL
```

**Diagram sources**
- [DeliveryResource.php:30-224](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L224)
- [CreateDelivery.php:11-34](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L11-L34)
- [ListDeliveries.php:9-19](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php#L9-L19)
- [ViewDelivery.php:19-177](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L19-L177)
- [LinesRelationManager.php:26-190](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L190)
- [MovementsRelationManager.php:10-56](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L56)
- [DeliveryService.php:15-165](file://app/Services/DeliveryService.php#L15-L165)
- [Delivery.php:25-118](file://app/Models/Delivery.php#L25-L118)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)
- [2026_11_27_000001_create_deliveries_table.php:12-42](file://database/migrations/2026_11_27_000001_create_deliveries_table.php#L12-L42)
- [2026_11_27_000002_create_delivery_lines_table.php:12-28](file://database/migrations/2026_11_27_000002_create_delivery_lines_table.php#L12-L28)

**Section sources**
- [README.md:1-115](file://README.md#L1-L115)

## Core Components
- Delivery model: Represents a delivery document with status lifecycle (draft, shipped, cancelled), timestamps, and audit fields. It auto-generates a unique code upon creation and provides helper methods for status checks and label formatting.
- DeliveryLine model: Represents each item line in a delivery, including quantity and optional notes. It formats quantities using localized number formatting.
- DeliveryService: Encapsulates business logic for creating, shipping, and cancelling deliveries. It enforces validation rules, performs stock checks, records inventory movements, and updates delivery status atomically within database transactions.
- Filament DeliveryResource: Defines the admin resource configuration, including form fields, table columns, filters, record actions, relation managers, and navigation metadata.
- CreateDelivery page: Creates a new delivery via DeliveryService and redirects to the view page.
- ListDeliveries page: Provides an infinite-scroll list with a header action to create deliveries.
- ViewDelivery page: Displays delivery details, allows editing notes, printing the delivery note, shipping, and cancelling deliveries with confirmation dialogs and notifications.
- LinesRelationManager: Manages delivery lines, allowing adding, editing, and deleting lines only when the parent delivery is in draft. It shows available stock per item and restricts selection to stockable items with positive balance at the selected warehouse.
- MovementsRelationManager: Shows outbound stock movements generated when a delivery is shipped.
- DeliveryPdfController: Generates a PDF delivery note for shipped deliveries by loading a Blade view and streaming the result.

**Section sources**
- [Delivery.php:25-118](file://app/Models/Delivery.php#L25-L118)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)
- [DeliveryService.php:15-165](file://app/Services/DeliveryService.php#L15-L165)
- [DeliveryResource.php:30-224](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L224)
- [CreateDelivery.php:11-34](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L11-L34)
- [ListDeliveries.php:9-19](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php#L9-L19)
- [ViewDelivery.php:19-177](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L19-L177)
- [LinesRelationManager.php:26-190](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L190)
- [MovementsRelationManager.php:10-56](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L56)
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)

## Architecture Overview
The delivery management system follows a layered architecture:
- Presentation layer: Filament resources and pages render forms, tables, and actions.
- Application layer: DeliveryService orchestrates business operations, validates inputs, and coordinates with inventory systems.
- Domain layer: Eloquent models define entities and relationships.
- Data layer: Migrations define persistent storage structures.

```mermaid
sequenceDiagram
participant Admin as "Admin User"
participant UI as "Filament Pages"
participant Service as "DeliveryService"
participant Models as "Delivery / DeliveryLine"
participant Inventory as "StockMovementService"
participant DB as "Database"
Admin->>UI : Create delivery
UI->>Service : create(attributes)
Service->>DB : Begin transaction
Service->>DB : Insert delivery (status=draft)
DB-->>Service : Delivery persisted
Service-->>UI : Return Delivery
Admin->>UI : Add lines (draft only)
UI->>Models : Persist DeliveryLine entries
Admin->>UI : Ship delivery
UI->>Service : ship(delivery)
Service->>DB : Lock delivery row
Service->>DB : Load lines with item
Service->>Inventory : Record outbound movements per line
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

**Diagram sources**
- [CreateDelivery.php:17-33](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L17-L33)
- [ViewDelivery.php:102-171](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L102-L171)
- [DeliveryService.php:22-152](file://app/Services/DeliveryService.php#L22-L152)
- [Delivery.php:48-55](file://app/Models/Delivery.php#L48-L55)
- [DeliveryLine.php:33-41](file://app/Models/DeliveryLine.php#L33-L41)

## Detailed Component Analysis

### Delivery Model
- Responsibilities:
  - Define fillable attributes and casts for dates and datetimes.
  - Auto-generate a unique delivery code on creation.
  - Provide status constants and helper methods for checking current status.
  - Expose relationships to warehouse, lines, movements, creator, shipper, and canceller.
- Key behaviors:
  - Status options mapping for UI labels.
  - Label accessor for friendly status display.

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
Delivery "1" --> "many" DeliveryLine : "has many"
```

**Diagram sources**
- [Delivery.php:25-118](file://app/Models/Delivery.php#L25-L118)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)

**Section sources**
- [Delivery.php:25-118](file://app/Models/Delivery.php#L25-L118)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)

### DeliveryService
- Responsibilities:
  - Create a new delivery as draft with required attributes.
  - Ship a delivery by validating status, ensuring at least one line, validating positive quantities, checking stock availability, recording outbound movements, and updating status to shipped.
  - Cancel a delivery from draft or shipped states; if already shipped, reverse stock movements before marking as cancelled.
- Validation and error handling:
  - Throws validation exceptions for invalid states, missing lines, non-positive quantities, and insufficient stock.
  - Uses database transactions and row-level locking to ensure consistency.
- Integration points:
  - Uses StockMovementService to record and delete inventory movements.
  - Relies on Item model for labeling shortages and lines.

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
StockOk --> |Yes| RecordMovements["Record outbound movements"]
RecordMovements --> UpdateStatus["Update status to shipped/cancelled"]
UpdateStatus --> End([Function Exit])
```

**Diagram sources**
- [DeliveryService.php:37-152](file://app/Services/DeliveryService.php#L37-L152)

**Section sources**
- [DeliveryService.php:15-165](file://app/Services/DeliveryService.php#L15-L165)

### Filament DeliveryResource
- Responsibilities:
  - Configure navigation group, labels, icons, and badge showing pending draft count.
  - Define form fields for warehouse, recipient, delivery date, and notes.
  - Define table columns, filters, and record actions including print delivery note and delete draft.
  - Register relation managers for lines and movements.
  - Map routes for index, create, and view pages.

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

**Diagram sources**
- [DeliveryResource.php:30-224](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L224)
- [LinesRelationManager.php:26-190](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L190)
- [MovementsRelationManager.php:10-56](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L56)

**Section sources**
- [DeliveryResource.php:30-224](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L224)

### CreateDelivery Page
- Responsibilities:
  - Delegate creation to DeliveryService with validated form data.
  - Redirect to the view page after successful creation.

**Section sources**
- [CreateDelivery.php:11-34](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L11-L34)

### ListDeliveries Page
- Responsibilities:
  - Provide an infinite-scroll list of deliveries.
  - Offer a header action to create new deliveries.

**Section sources**
- [ListDeliveries.php:9-19](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php#L9-L19)

### ViewDelivery Page
- Responsibilities:
  - Display delivery information and allow editing notes.
  - Provide actions to print delivery note, ship, and cancel with confirmation dialogs and notifications.
  - Handle validation exceptions gracefully and show user-friendly messages.

```mermaid
sequenceDiagram
participant Admin as "Admin User"
participant View as "ViewDelivery Page"
participant Service as "DeliveryService"
Admin->>View : Click "Ship"
View->>Service : ship(delivery)
alt Success
Service-->>View : Updated delivery
View-->>Admin : Success notification
else Validation error
Service-->>View : ValidationException
View-->>Admin : Error notification
end
Admin->>View : Click "Cancel"
View->>Service : cancel(delivery)
alt Success
Service-->>View : Updated delivery
View-->>Admin : Success notification
else Validation error
Service-->>View : ValidationException
View-->>Admin : Error notification
end
```

**Diagram sources**
- [ViewDelivery.php:102-171](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L102-L171)
- [DeliveryService.php:37-152](file://app/Services/DeliveryService.php#L37-L152)

**Section sources**
- [ViewDelivery.php:19-177](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L19-L177)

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

**Section sources**
- [MovementsRelationManager.php:10-56](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L56)

### DeliveryPdfController
- Responsibilities:
  - Generate a PDF delivery note for shipped deliveries.
  - Load necessary relationships and stream the PDF with a filename derived from the delivery code.

**Section sources**
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)

## Dependency Analysis
The delivery feature has clear dependencies across layers:
- Filament pages depend on DeliveryService for business operations.
- DeliveryService depends on Delivery and DeliveryLine models and integrates with StockMovementService for inventory changes.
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
DS --> SMS["StockMovementService"]
PMC["DeliveryPdfController"] --> DM
```

**Diagram sources**
- [CreateDelivery.php:17-33](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L17-L33)
- [ViewDelivery.php:102-171](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L102-L171)
- [DeliveryResource.php:208-213](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L208-L213)
- [DeliveryService.php:95-108](file://app/Services/DeliveryService.php#L95-L108)
- [DeliveryPdfController.php:15-19](file://app/Http/Controllers/DeliveryPdfController.php#L15-L19)

**Section sources**
- [DeliveryService.php:15-165](file://app/Services/DeliveryService.php#L15-L165)
- [DeliveryResource.php:30-224](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L224)

## Performance Considerations
- Use of database transactions and row-level locking ensures data integrity during critical operations like shipping and cancellation.
- Loading relationships efficiently (e.g., withCount for lines, eager loading for PDF generation) reduces N+1 queries.
- Infinite scrolling and paginated lists improve UI responsiveness for large datasets.
- Caching balances within relation managers avoids repeated queries for available stock.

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
- PDF not available:
  - Only shipped deliveries can generate a delivery note PDF.
  - Ensure relationships (warehouse, lines.item.baseUom, shipper, creator) are loaded.

**Section sources**
- [DeliveryService.php:43-92](file://app/Services/DeliveryService.php#L43-L92)
- [DeliveryService.php:130-142](file://app/Services/DeliveryService.php#L130-L142)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)

## Conclusion
The Delivery Management System provides a robust workflow for managing outbound deliveries, integrating closely with inventory management to maintain accurate stock levels. The separation of concerns between UI, business logic, and data layers ensures clarity and maintainability. Filament’s admin interface offers a comprehensive set of tools for users to manage deliveries effectively, while the service layer guarantees data consistency and correctness through transactions and validations.

[No sources needed since this section summarizes without analyzing specific files]