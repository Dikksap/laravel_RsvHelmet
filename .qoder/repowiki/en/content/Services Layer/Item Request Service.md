# Item Request Service

<cite>
**Referenced Files in This Document**
- [ItemRequestService.php](file://app/Services/ItemRequestService.php)
- [ItemRequest.php](file://app/Models/ItemRequest.php)
- [ItemRequestLine.php](file://app/Models/ItemRequestLine.php)
- [ItemRequestSetting.php](file://app/Models/ItemRequestSetting.php)
- [StockMovementService.php](file://app/Services/StockMovementService.php)
- [ItemRequestPdfController.php](file://app/Http/Controllers/ItemRequestPdfController.php)
- [ItemRequestForm.php](file://app/Livewire/ItemRequestForm.php)
- [web.php](file://routes/web.php)
- [item-request.blade.php](file://resources/views/pdf/item-request.blade.php)
- [ItemRequestSettings.php](file://app/Filament/Pages/ItemRequestSettings.php)
- [ItemRequestResource.php](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php)
</cite>

## Update Summary
**Changes Made**
- Updated approval workflow documentation to reflect enhanced flexibility allowing approved quantities to exceed requested quantities
- Added division-specific processing section documenting grouping by origin warehouse per division
- Enhanced validation rules section to show validation moved from approval stage to transfer process
- Updated business rules for item allocation to accommodate flexible inventory management
- Added production batch information integration for accurate stock allocation tracking
- Enhanced error handling documentation for insufficient stock scenarios during transfers
- Updated bulk approval schema documentation with improved column organization

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Core Components](#core-components)
4. [Architecture Overview](#architecture-overview)
5. [Detailed Component Analysis](#detailed-component-analysis)
6. [Division-Specific Processing](#division-specific-processing)
7. [Bulk Approval Schema](#bulk-approval-schema)
8. [Dependency Analysis](#dependency-analysis)
9. [Performance Considerations](#performance-considerations)
10. [Troubleshooting Guide](#troubleshooting-guide)
11. [Conclusion](#conclusion)

## Introduction
This document explains the item request processing and validation system centered on the `ItemRequestService`. It covers how requests are created, validated, approved or rejected, how inventory is allocated through warehouse transfers, and how PDF documents are generated for sharing. The documentation also describes the request lifecycle, approval workflow, integration with inventory management, business rules for allocation and partial approvals, and error handling for invalid inputs, insufficient stock, and rejections.

**Updated** The approval workflow now supports flexible quantity management where approved quantities can exceed requested quantities when sufficient warehouse stock is available, with validation moved to the transfer process for more efficient inventory management. The system now includes division-specific processing with grouping by origin warehouse per division instead of globally, ensuring accurate stock allocation while preventing cross-division stock conflicts.

## Project Structure
The item request feature spans service logic, Eloquent models, a Livewire form, a PDF controller, routing, and a Blade template:

- Service layer:
  - `ItemRequestService` handles approval, rejection, status resolution, and coordination with inventory transfers.
  - `StockMovementService` performs stock checks and creates transfer movements between warehouses.
- Models:
  - `ItemRequest` represents the overall request header, including status, approval metadata, and relationships to lines and movements.
  - `ItemRequestLine` represents each requested item line, including per-line approval state and quantities.
  - `ItemRequestSetting` stores default origin and destination warehouses used during approval, with division-specific overrides.
- UI and presentation:
  - `ItemRequestForm` (Livewire) validates user input, creates requests, and generates signed PDF links.
  - `ItemRequestPdfController` renders a signed PDF using a Blade view.
  - `item-request.blade.php` is the PDF template wrapper that includes the shared document view.
  - `ItemRequestSettings` manages division-specific warehouse configurations and production batch settings.
- Routing:
  - Public routes expose the creation form and the signed PDF endpoint.

```mermaid
graph TB
User["User"] --> Form["Livewire ItemRequestForm"]
Form --> DB["Database<br/>ItemRequest / ItemRequestLine"]
Admin["Approver"] --> Approve["ItemRequestService.approve()"]
Approve --> Settings["ItemRequestSetting.forDivision()"]
Approve --> Stock["StockMovementService.transferMany()"]
Stock --> Inventory["InventoryBalance / InventoryMovement"]
Viewer["Viewer"] --> PdfRoute["Route: /permintaan-barang/{id}/pdf"]
PdfRoute --> PdfController["ItemRequestPdfController"]
PdfController --> PdfView["Blade PDF Template"]
SettingsManager["ItemRequestSettings"] --> DivisionConfig["Division-specific<br/>warehouse & batch config"]
```

**Diagram sources**
- [ItemRequestService.php:22-185](file://app/Services/ItemRequestService.php#L22-L185)
- [StockMovementService.php:209-289](file://app/Services/StockMovementService.php#L209-L289)
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [ItemRequestPdfController.php:11-17](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L17)
- [web.php:11-17](file://routes/web.php#L11-L17)
- [ItemRequestSettings.php:45-71](file://app/Filament/Pages/ItemRequestSettings.php#L45-L71)

**Section sources**
- [ItemRequestService.php:14-254](file://app/Services/ItemRequestService.php#L14-L254)
- [ItemRequest.php:26-135](file://app/Models/ItemRequest.php#L26-L135)
- [ItemRequestLine.php:21-86](file://app/Models/ItemRequestLine.php#L21-86)
- [ItemRequestSetting.php:13-38](file://app/Models/ItemRequestSetting.php#L13-L38)
- [StockMovementService.php:17-453](file://app/Services/StockMovementService.php#L17-L453)
- [ItemRequestForm.php:22-316](file://app/Livewire/ItemRequestForm.php#L22-L316)
- [ItemRequestPdfController.php:9-20](file://app/Http/Controllers/ItemRequestPdfController.php#L9-L20)
- [web.php:11-18](file://routes/web.php#L11-L18)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)
- [ItemRequestSettings.php:24-257](file://app/Filament/Pages/ItemRequestSettings.php#L24-L257)

## Core Components
- `ItemRequestService`: Encapsulates approval and rejection workflows, validates warehouse configuration, enforces per-line decisions, updates approval states, resolves final request status, and triggers inventory transfers for approved items.
- `ItemRequest` model: Defines statuses (`pending`, `processing`, `completed`, `partial`, `rejected`), helper methods for status checks, and relationships to lines, movements, warehouses, and users.
- `ItemRequestLine` model: Represents individual requested items, their requested quantity, approval status, approved quantity, and optional rejection notes.
- `ItemRequestSetting` model: Provides the current global setting for default origin and destination warehouses used by approval, with division-specific overrides and production batch tracking.
- `StockMovementService`: Validates and executes stock transfers, including multi-item transfers, shortage checks, and balance updates.
- `ItemRequestForm` (Livewire): Handles request creation, client-side validation, duplicate prevention, and signed PDF link generation.
- `ItemRequestPdfController`: Renders a signed PDF for an existing request.
- `ItemRequestSettings`: Manages division-specific warehouse configurations and production batch settings for approval workflows.

**Section sources**
- [ItemRequestService.php:22-254](file://app/Services/ItemRequestService.php#L22-L254)
- [ItemRequest.php:31-135](file://app/Models/ItemRequest.php#L31-L135)
- [ItemRequestLine.php:26-86](file://app/Models/ItemRequestLine.php#L26-L86)
- [ItemRequestSetting.php:18-38](file://app/Models/ItemRequestSetting.php#L18-L38)
- [StockMovementService.php:209-289](file://app/Services/StockMovementService.php#L209-L289)
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [ItemRequestPdfController.php:11-17](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L17)
- [ItemRequestSettings.php:24-257](file://app/Filament/Pages/ItemRequestSettings.php#L24-L257)

## Architecture Overview
The end-to-end flow consists of three main phases:

1. Request Creation
   - A user fills out the Livewire form.
   - Validation ensures required fields, active divisions, valid items, positive quantities, and no duplicate items.
   - The request header and lines are persisted; a unique code is auto-generated.

2. Approval Workflow
   - An approver calls `ItemRequestService::approve()` with per-line decisions.
   - The service locks the request and its lines, validates warehouse settings, validates decisions, and optionally transfers stock for approved items.
   - **Enhanced**: Approved quantities can now exceed requested quantities when sufficient warehouse stock is available.
   - Per-line approval states and quantities are updated.
   - The request status becomes `completed`, `partial`, or `rejected` based on line outcomes.

3. Document Generation
   - After submission, the form can generate a signed PDF URL.
   - The signed route invokes the PDF controller, which loads the request with related data and streams a PDF.

```mermaid
sequenceDiagram
participant User as "User"
participant Form as "ItemRequestForm"
participant DB as "Database"
participant Approver as "Approver"
participant Service as "ItemRequestService"
participant Settings as "ItemRequestSetting"
participant Stock as "StockMovementService"
participant PDF as "ItemRequestPdfController"
User->>Form : Submit request
Form->>DB : Create ItemRequest + lines
Note over Form,DB : Code auto-generated
Approver->>Service : approve(request, decisions)
Service->>Settings : forDivision(division_id)
Service->>DB : Lock request + lines
Service->>Stock : transferMany(approved items)
Note over Service,Stock : Flexible quantity validation<br/>at transfer stage
Stock-->>Service : Transfer results
Service->>DB : Update line approvals + request status
User->>PDF : Signed PDF URL
PDF->>DB : Load request with relations
PDF-->>User : Stream PDF
```

**Diagram sources**
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [ItemRequestService.php:22-185](file://app/Services/ItemRequestService.php#L22-L185)
- [StockMovementService.php:209-289](file://app/Services/StockMovementService.php#L209-L289)
- [ItemRequestPdfController.php:11-17](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L17)

## Detailed Component Analysis

### ItemRequestService
Responsibilities:
- Approve a pending request with per-line decisions.
- Reject a pending request globally without changing stock.
- Resolve final request status from line-level approval outcomes.
- Validate warehouse configuration and decision inputs.
- Coordinate inventory transfers for approved items.

Key behaviors:
- `approve(ItemRequest $itemRequest, array $attributes)`:
  - Uses a database transaction and row-level locking to prevent concurrent modifications.
  - Ensures the request is pending.
  - Reads default origin and destination warehouses from `ItemRequestSetting::forDivision($locked->division_id)` with division-specific overrides.
  - Validates that both warehouses are configured, active, and different.
  - Loads all lines with associated items under lock.
  - Requires a decision for every line.
  - For rejected lines, requires a non-empty rejection note within length limits.
  - **Enhanced**: For approved lines, allows any positive approved quantity without requiring it to not exceed the requested quantity.
  - Calls `StockMovementService::transferMany()` when there are approved items.
  - Updates per-line approval status, approved quantity, and rejection notes.
  - Resolves the request status to `completed`, `partial`, or `rejected`.
  - Records approver/rejector timestamps and notes at the request level.

- `reject(ItemRequest $itemRequest, string $reason)`:
  - Validates that the reason is non-empty.
  - Locks the request, ensures it is pending, sets request status to rejected, and marks all lines as rejected with the provided reason.

- `resolveStatus(Collection $lines)`:
  - Returns `rejected` if all lines are rejected.
  - Returns `completed` if all lines are approved and fully covered by approved quantities.
  - Otherwise returns `partial`.

Error handling:
- Throws `ValidationException` for missing or invalid warehouse configuration, same origin/destination, inactive warehouses, missing line decisions, empty rejection notes, unmapped items, invalid approved quantities, and attempts to process non-pending requests.

```mermaid
flowchart TD
Start(["approve() entry"]) --> Lock["Lock request + lines"]
Lock --> CheckPending{"Is pending?"}
CheckPending --> |No| ErrorPending["Throw validation error"]
CheckPending --> |Yes| LoadSettings["Load ItemRequestSetting.forDivision()"]
LoadSettings --> ValidateWarehouses["Validate origin/destination<br/>active and different"]
ValidateWarehouses --> LoadLines["Load lines with items"]
LoadLines --> ValidateDecisions["Validate per-line decisions"]
ValidateDecisions --> ApprovedItems{"Any approved items?"}
ApprovedItems --> |Yes| Transfer["StockMovementService.transferMany()<br/>Flexible quantity validation"]
ApprovedItems --> |No| UpdateLines["Update line approvals"]
Transfer --> UpdateLines
UpdateLines --> ResolveStatus["Resolve request status"]
ResolveStatus --> SaveRequest["Save request metadata"]
SaveRequest --> End(["Return refreshed request"])
ErrorPending --> End
```

**Diagram sources**
- [ItemRequestService.php:22-185](file://app/Services/ItemRequestService.php#L22-L185)

**Section sources**
- [ItemRequestService.php:22-254](file://app/Services/ItemRequestService.php#L22-L254)

### ItemRequest Model
Responsibilities:
- Define request statuses and labels.
- Auto-generate a unique request code upon creation.
- Provide relationship helpers for division, lines, movements, warehouses, approver, and rejecter.
- Expose convenience methods for checking status.

Important details:
- Status constants include `pending`, `processing`, `completed`, `partial`, and `rejected`.
- The code format is generated automatically after creation.
- Relationships support navigation to related entities for reporting and PDF generation.

**Section sources**
- [ItemRequest.php:26-135](file://app/Models/ItemRequest.php#L26-L135)

### ItemRequestLine Model
Responsibilities:
- Represent each requested item line.
- Track requested quantity, approval status, approved quantity, and rejection notes.
- Provide helper methods to check if a line is approved or rejected.

Important details:
- Quantity and approved quantity are cast to decimal precision.
- Relationship to the parent request and the mapped item.

**Section sources**
- [ItemRequestLine.php:21-86](file://app/Models/ItemRequestLine.php#L21-L86)

### ItemRequestSetting Model
Responsibilities:
- Store the current default origin and destination warehouses used during approval.
- Provide singleton-like accessor to retrieve or create the current setting.
- Support division-specific overrides for warehouse and production batch configurations.

Important details:
- `current()` returns the single configuration row, creating it if absent.
- `forDivision(?int $divisionId)` returns division-specific settings with fallback to defaults.
- `resolveFor(?int $divisionId)` provides read-only access to division-specific settings.
- `isConfigured()` indicates whether both warehouses are set.

**Section sources**
- [ItemRequestSetting.php:13-38](file://app/Models/ItemRequestSetting.php#L13-L38)

### StockMovementService Integration
Responsibilities relevant to item requests:
- `transferMany(array $attributes)` validates origin/destination warehouses, aggregates quantities per item, checks available stock, and creates paired outgoing/incoming inventory movements.
- **Enhanced**: Shortage detection occurs during the transfer process rather than at approval time, allowing flexible quantity management.

Integration points:
- `ItemRequestService::approve()` passes approved items, warehouse IDs, occurrence time, reference code, note, requester ID, and the request ID to `transferMany()`.
- Successful transfers update `InventoryBalance` and record `InventoryMovement` entries linked to the request.

Error handling:
- Throws validation exceptions for missing warehouses, same origin/destination, zero or negative quantities, and insufficient stock.

**Section sources**
- [StockMovementService.php:209-289](file://app/Services/StockMovementService.php#L209-L289)
- [StockMovementService.php:346-387](file://app/Services/StockMovementService.php#L346-L387)

### Request Creation via Livewire Form
Responsibilities:
- Render the request form with active divisions and active items.
- Validate required fields, ensure active divisions and items, enforce positive quantities, and prevent duplicate items.
- Persist the request and lines inside a transaction.
- Generate a signed PDF URL for the submitted request.

Validation rules:
- Requester name, division, and at least one line are required.
- Each line must have either a selected active item or a manual item name.
- Duplicate items are prevented across lines.
- Quantities must be numeric and greater than zero.

Post-submission behavior:
- Sets success flags, captures the request code and ID, resets validation, and prepares a share message and signed PDF URL.

**Section sources**
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [ItemRequestForm.php:174-208](file://app/Livewire/ItemRequestForm.php#L174-L208)
- [ItemRequestForm.php:210-262](file://app/Livewire/ItemRequestForm.php#L210-L262)

### PDF Generation
Responsibilities:
- Provide a signed route for downloading a PDF of a specific request.
- Load necessary relations for rendering.
- Stream the PDF with a filename derived from the request code.

Template usage:
- The PDF controller uses a Blade view that includes the shared document view with a PDF mode flag.

Routing:
- The signed route is exposed under `/permintaan-barang/{itemRequest}/pdf`.

**Section sources**
- [ItemRequestPdfController.php:11-17](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L17)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)
- [web.php:15-17](file://routes/web.php#L15-L17)

## Division-Specific Processing

The approval system now supports division-specific processing with grouping by origin warehouse per division instead of globally. This enhancement ensures accurate stock allocation per division while preventing cross-division stock conflicts.

### Division Override Configuration
- Each division can have its own origin and destination warehouse configuration.
- If a division doesn't have specific settings, the system falls back to default warehouse settings.
- Production batch information is stored per division for accurate tracking.

### Grouping Logic
- Requests are grouped by origin warehouse per division during bulk approval.
- The same item from multiple requests is merged into one row with summed quantities.
- Stock availability is calculated separately for each division's origin warehouse.

### Implementation Details
- `ItemRequestSetting::forDivision()` retrieves division-specific settings with fallback to defaults.
- Bulk approval groups items by `origin_warehouse_id|item_id` key.
- Each group maintains separate stock calculations and approval decisions.

```mermaid
flowchart TD
Request["Item Request"] --> Division["Division ID"]
Division --> Settings["ItemRequestSetting.forDivision()"]
Settings --> HasOverride{"Division has override?"}
HasOverride --> |Yes| UseOverride["Use division-specific<br/>warehouse & batch"]
HasOverride --> |No| UseDefault["Use default<br/>warehouse & batch"]
UseOverride --> Group["Group by origin warehouse"]
UseDefault --> Group
Group --> StockCalc["Calculate stock per division"]
StockCalc --> Approval["Process approval"]
```

**Diagram sources**
- [ItemRequestSetting.php:29-53](file://app/Models/ItemRequestSetting.php#L29-L53)
- [ItemRequestResource.php:682-741](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L682-L741)

**Section sources**
- [ItemRequestSetting.php:29-53](file://app/Models/ItemRequestSetting.php#L29-L53)
- [ItemRequestResource.php:682-741](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L682-L741)
- [ItemRequestSettings.php:105-190](file://app/Filament/Pages/ItemRequestSettings.php#L105-L190)

## Bulk Approval Schema

The bulk approval interface has been enhanced with improved column organization and division-aware grouping.

### Column Organization
- **Origin Display**: Shows the origin warehouse name for each group.
- **Item Label**: Displays the item name or manual item description.
- **Requested Quantity**: Total quantity requested across all grouped lines.
- **Available Display**: Shows available stock for the division's origin warehouse.
- **Approval Status**: Indicates whether the group can be approved.
- **Quantity**: Editable field for approved quantity.
- **Rejection Note**: Required when rejecting a group.

### Grouping Behavior
- Items are grouped by origin warehouse and item ID.
- Manual items are grouped by normalized item name.
- Each group contains references to all original request lines.
- Stock availability is calculated per division's origin warehouse.

### Data Structure
- `lines_json`: JSON array containing all original line references.
- `request_codes`: Comma-separated list of request codes in the group.
- `origin_display`: Human-readable origin warehouse name.
- `item_label`: Display label for the item.
- `requested_quantity`: Summed quantity from all lines.
- `available_display`: Formatted available stock amount.

**Section sources**
- [ItemRequestResource.php:682-741](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L682-L741)
- [ItemRequestResource.php:743-752](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L743-L752)

## Dependency Analysis
The following diagram shows key dependencies among components involved in item request processing:

```mermaid
classDiagram
class ItemRequestService {
+approve(itemRequest, attributes) ItemRequest
+reject(itemRequest, reason) ItemRequest
-resolveStatus(lines) string
-lineLabel(line) string
-ensurePending(itemRequest) void
}
class ItemRequest {
+status
+lines()
+movements()
+warehouse()
+destinationWarehouse()
+approver()
+rejecter()
+isPending() bool
+isCompleted() bool
+isPartiallyApproved() bool
+isRejected() bool
}
class ItemRequestLine {
+approval_status
+approved_quantity
+rejection_note
+request()
+item()
+isApproved() bool
+isRejected() bool
}
class ItemRequestSetting {
+current() self
+forDivision(divisionId) self
+resolveFor(divisionId) self?
+isConfigured() bool
+warehouse()
+destinationWarehouse()
+productionBatch()
}
class StockMovementService {
+transferMany(attributes) array
+onHand(itemId, warehouseId) float
+applyDelta(itemId, warehouseId, delta) void
}
class ItemRequestSettings {
+mount() void
+form(schema) Schema
+save() void
}
ItemRequestService --> ItemRequest : "reads/writes"
ItemRequestService --> ItemRequestLine : "updates"
ItemRequestService --> ItemRequestSetting : "reads division settings"
ItemRequestService --> StockMovementService : "transfers"
ItemRequest --> ItemRequestLine : "has many"
ItemRequest --> ItemRequest : "self-status"
ItemRequestSetting --> Division : "belongs to"
ItemRequestSetting --> Warehouse : "belongs to"
ItemRequestSetting --> ProductionBatch : "belongs to"
ItemRequestSettings --> ItemRequestSetting : "manages"
```

**Diagram sources**
- [ItemRequestService.php:22-254](file://app/Services/ItemRequestService.php#L22-L254)
- [ItemRequest.php:26-135](file://app/Models/ItemRequest.php#L26-L135)
- [ItemRequestLine.php:21-86](file://app/Models/ItemRequestLine.php#L21-L86)
- [ItemRequestSetting.php:13-38](file://app/Models/ItemRequestSetting.php#L13-L38)
- [StockMovementService.php:209-289](file://app/Services/StockMovementService.php#L209-L289)
- [ItemRequestSettings.php:24-257](file://app/Filament/Pages/ItemRequestSettings.php#L24-L257)

## Performance Considerations
- Database locking:
  - Approval uses `lockForUpdate()` on both the request and its lines to prevent race conditions during concurrent approvals.
- Transaction boundaries:
  - Approval and rejection wrap multiple writes in transactions to maintain consistency.
- Stock aggregation:
  - `transferMany()` aggregates quantities per item before checking stock and creating movements, reducing repeated lookups.
- Relation loading:
  - PDF generation explicitly loads only needed relations to minimize query overhead.
- Division-specific queries:
  - Division settings are resolved efficiently with proper indexing on `division_id`.

Recommendations:
- Keep approval operations short-lived and avoid heavy computations inside transactions.
- Use indexed queries for frequent filters such as active warehouses and active items.
- Consider caching frequently accessed configuration like `ItemRequestSetting::forDivision()` if read-heavy.
- Optimize bulk approval queries by preloading division settings and inventory balances.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:

- Invalid request creation:
  - Missing requester name, division, or lines will fail validation.
  - Duplicate items across lines are blocked.
  - Ensure active divisions and active items are selected.

- Insufficient stock during approval:
  - **Enhanced**: Stock validation now occurs during the transfer process rather than at approval time. If approved quantities exceed available stock, `StockMovementService` throws a validation exception listing shortages.
  - Reduce approved quantities or increase stock before approving.
  - The system now allows approving quantities larger than requested, but stock availability is checked during transfer.

- Rejection errors:
  - Global rejection requires a non-empty reason.
  - Per-line rejection requires a non-empty rejection note with a maximum length limit.

- Warehouse configuration errors:
  - Origin and destination warehouses must be configured, active, and different.
  - Configure them via the item request settings interface.
  - Division-specific overrides must have both origin and destination warehouses set together.

- Attempting to process non-pending requests:
  - Only requests with status `pending` can be approved or rejected.

- Division-specific processing issues:
  - Division overrides require both origin and destination warehouses to be set simultaneously.
  - If a division has no override, the system falls back to default warehouse settings.
  - Production batch validation ensures only active batches are used for transfers.

**Section sources**
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [ItemRequestForm.php:174-208](file://app/Livewire/ItemRequestForm.php#L174-L208)
- [ItemRequestService.php:35-105](file://app/Services/ItemRequestService.php#L35-L105)
- [ItemRequestService.php:191-221](file://app/Services/ItemRequestService.php#L191-L221)
- [StockMovementService.php:249-265](file://app/Services/StockMovementService.php#L249-L265)
- [ItemRequestSettings.php:126-184](file://app/Filament/Pages/ItemRequestSettings.php#L126-L184)

## Conclusion
The `ItemRequestService` centralizes the approval and rejection workflow for item requests, enforcing strict validation, safe concurrency, and consistent inventory updates. Combined with the Livewire form for creation and the PDF controller for document generation, the system provides a complete lifecycle from request submission to fulfillment and documentation. 

**Enhanced** The improved approval workflow now offers greater flexibility by allowing approved quantities to exceed requested quantities when sufficient warehouse stock is available, with validation moved to the transfer process for more efficient inventory management. The new division-specific processing ensures accurate stock allocation per division while preventing cross-division stock conflicts through intelligent grouping by origin warehouse. Proper configuration of warehouses, careful validation of per-line decisions, and adherence to stock availability rules are essential to maintaining accurate inventory and reliable approvals.

[No sources needed since this section summarizes without analyzing specific files]