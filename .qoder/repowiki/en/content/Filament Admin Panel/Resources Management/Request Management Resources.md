# Request Management Resources

<cite>
**Referenced Files in This Document**
- [ItemRequestResource.php](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php)
- [LinesRelationManager.php](file://app/Filament/Resources/ItemRequests/RelationManagers/LinesRelationManager.php)
- [ExternalItemMappingResource.php](file://app/Filament/Resources/ExternalItemMappings/ExternalItemMappingResource.php)
- [ExternalSyncedBarangResource.php](file://app/Filament/Resources/ExternalSyncedBarangs/ExternalSyncedBarangResource.php)
- [ItemRequest.php](file://app/Models/ItemRequest.php)
- [ItemRequestLine.php](file://app/Models/ItemRequestLine.php)
- [ItemRequestSetting.php](file://app/Models/ItemRequestSetting.php)
- [ExternalItemMapping.php](file://app/Models/ExternalItemMapping.php)
- [ExternalSyncedBarang.php](file://app/Models/ExternalSyncedBarang.php)
- [ItemRequestService.php](file://app/Services/ItemRequestService.php)
- [ItemRequestPdfController.php](file://app/Http/Controllers/ItemRequestPdfController.php)
- [ItemRequestForm.php](file://app/Livewire/ItemRequestForm.php)
- [ExternalBarangApiService.php](file://app/Services/ExternalBarangApiService.php)
- [ExternalBarangSyncService.php](file://app/Services/ExternalBarangSyncService.php)
- [SyncExternalBarangCommand.php](file://app/Console/Commands/SyncExternalBarangCommand.php)
- [item-request.blade.php](file://resources/views/pdf/item-request.blade.php)
- [ItemRequestBulkApprovalTest.php](file://tests/Feature/ItemRequestBulkApprovalTest.php)
- [ItemRequestListFilterTest.php](file://tests/Feature/ItemRequestListFilterTest.php)
</cite>

## Update Summary
**Changes Made**
- Enhanced approval workflow UI with expanded modal width and improved column layouts
- Added advanced date range filtering with visual filter indicators
- Implemented comprehensive bulk approval capabilities for multiple requests
- Integrated real-time inventory calculations with stock availability checks
- Improved UI/UX with TextEntry components and autosize functionality
- Added visual filter indicators showing active filter states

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
This document explains the request management resources and related services that handle item requests, approval workflows, PDF generation, external system integration, and data synchronization. It covers:
- ItemRequestResource for managing item requests with advanced filtering, bulk approvals, and enhanced UI/UX
- LinesRelationManager for request line items and mapping
- ExternalItemMappingResource for external-to-internal item mapping configuration
- ExternalSyncedBarangResource for monitoring synced external units
- Approval process orchestration via ItemRequestService
- PDF generation integration for printable request documents
- Livewire form for request submission
- External API service and sync service for inventory synchronization

## Project Structure
The request management feature spans Filament resources, Eloquent models, services, a Livewire form, a PDF controller, and console commands. The diagram below maps the main components to their source files.

```mermaid
graph TB
subgraph "Filament Admin"
IR["ItemRequestResource"]
LRM["LinesRelationManager"]
EIM["ExternalItemMappingResource"]
ESB["ExternalSyncedBarangResource"]
end
subgraph "Domain Models"
IRM["ItemRequest"]
IRL["ItemRequestLine"]
IRS["ItemRequestSetting"]
EIMM["ExternalItemMapping"]
ESBB["ExternalSyncedBarang"]
end
subgraph "Services"
IRSvc["ItemRequestService"]
EApi["ExternalBarangApiService"]
ESync["ExternalBarangSyncService"]
end
subgraph "UI & Integration"
LWF["ItemRequestForm (Livewire)"]
PDF["ItemRequestPdfController"]
CMD["SyncExternalBarangCommand"]
BLADE["PDF Blade View"]
end
IR --> IRSvc
LRM --> IRL
EIM --> EApi
ESB --> ESBB
IRSvc --> IRM
IRSvc --> IRL
IRSvc --> IRS
ESync --> EApi
ESync --> ESBB
ESync --> EIMM
LWF --> IRM
PDF --> BLADE
CMD --> ESync
```

**Diagram sources**
- [ItemRequestResource.php:46-824](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L46-L824)
- [LinesRelationManager.php:17-113](file://app/Filament/Resources/ItemRequests/RelationManagers/LinesRelationManager.php#L17-L113)
- [ExternalItemMappingResource.php:30-229](file://app/Filament/Resources/ExternalItemMappings/ExternalItemMappingResource.php#L30-L229)
- [ExternalSyncedBarangResource.php:16-111](file://app/Filament/Resources/ExternalSyncedBarangs/ExternalSyncedBarangResource.php#L16-L111)
- [ItemRequest.php:26-135](file://app/Models/ItemRequest.php#L26-L135)
- [ItemRequestLine.php:21-80](file://app/Models/ItemRequestLine.php#L21-L80)
- [ItemRequestSetting.php:13-38](file://app/Models/ItemRequestSetting.php#L13-L38)
- [ExternalItemMapping.php:23-49](file://app/Models/ExternalItemMapping.php#L23-L49)
- [ExternalSyncedBarang.php:23-62](file://app/Models/ExternalSyncedBarang.php#L23-L62)
- [ItemRequestService.php:14-258](file://app/Services/ItemRequestService.php#L14-L258)
- [ExternalBarangApiService.php:10-188](file://app/Services/ExternalBarangApiService.php#L10-L188)
- [ExternalBarangSyncService.php:14-242](file://app/Services/ExternalBarangSyncService.php#L14-L242)
- [SyncExternalBarangCommand.php:9-90](file://app/Console/Commands/SyncExternalBarangCommand.php#L9-L90)
- [ItemRequestPdfController.php:9-20](file://app/Http/Controllers/ItemRequestPdfController.php#L9-L20)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)

**Section sources**
- [ItemRequestResource.php:46-824](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L46-L824)
- [ExternalItemMappingResource.php:30-229](file://app/Filament/Resources/ExternalItemMappings/ExternalItemMappingResource.php#L30-L229)
- [ExternalSyncedBarangResource.php:16-111](file://app/Filament/Resources/ExternalSyncedBarangs/ExternalSyncedBarangResource.php#L16-L111)

## Core Components
- ItemRequestResource: Enhanced admin UI for viewing and approving/rejecting item requests with advanced date range filtering, bulk approval capabilities, real-time inventory calculations, and visual filter indicators; integrates approval modal, warehouse settings checks, and status badges.
- LinesRelationManager: Manages request lines, supports manual item name entry, mapping to internal items, and per-line approval status display.
- ExternalItemMappingResource: Configures mappings between external product variants and internal items; includes quick selection from external API variants.
- ExternalSyncedBarangResource: Read-only view of synchronized external units, including status, warehouse, and movement references.
- ItemRequestService: Orchestrates approval logic, validation, stock transfers, and status resolution.
- ExternalBarangApiService: Communicates with external production API for variant lists and details.
- ExternalBarangSyncService: Syncs external finished goods into internal inventory based on mappings and filters.
- ItemRequestPdfController + Blade view: Generates downloadable PDFs for approved or submitted requests.
- ItemRequestForm (Livewire): Public-facing form for creating item requests with dynamic item search and duplicate prevention.

**Section sources**
- [ItemRequestResource.php:88-272](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L88-L272)
- [LinesRelationManager.php:23-111](file://app/Filament/Resources/ItemRequests/RelationManagers/LinesRelationManager.php#L23-L111)
- [ExternalItemMappingResource.php:48-213](file://app/Filament/Resources/ExternalItemMappings/ExternalItemMappingResource.php#L48-L213)
- [ExternalSyncedBarangResource.php:39-97](file://app/Filament/Resources/ExternalSyncedBarangs/ExternalSyncedBarangResource.php#L39-L97)
- [ItemRequestService.php:22-258](file://app/Services/ItemRequestService.php#L22-L258)
- [ExternalBarangApiService.php:33-188](file://app/Services/ExternalBarangApiService.php#L33-L188)
- [ExternalBarangSyncService.php:40-242](file://app/Services/ExternalBarangSyncService.php#L40-L242)
- [ItemRequestPdfController.php:11-18](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L18)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)
- [ItemRequestForm.php:95-152](file://app/Livewire/ItemRequestForm.php#L95-L152)

## Architecture Overview
The system combines admin workflows, public forms, services, and external integrations:
- Users submit requests via Livewire form; requests are stored as ItemRequest with multiple ItemRequestLine entries.
- Admins approve or reject requests through ItemRequestResource with advanced filtering and bulk operations; approvals trigger stock transfers via StockMovementService and update statuses.
- External systems provide product variants; admins map them to internal items using ExternalItemMappingResource.
- A scheduled or manual command triggers ExternalBarangSyncService to pull finished goods from the external API, apply mappings, and record inventory movements.
- PDF generation provides printable documentation for requests.

```mermaid
sequenceDiagram
participant User as "User"
participant Form as "ItemRequestForm"
participant Model as "ItemRequest / ItemRequestLine"
participant Admin as "ItemRequestResource"
participant Service as "ItemRequestService"
participant Movement as "StockMovementService"
participant PDF as "ItemRequestPdfController"
participant View as "PDF Blade"
User->>Form : Submit request with lines
Form->>Model : Create request and lines
Admin->>Service : Approve/Reject decision
Service->>Movement : Transfer approved quantities
Service->>Model : Update statuses and timestamps
User->>PDF : Download PDF
PDF->>View : Render PDF template
```

**Diagram sources**
- [ItemRequestForm.php:95-152](file://app/Livewire/ItemRequestForm.php#L95-L152)
- [ItemRequestResource.php:274-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L274-L446)
- [ItemRequestService.php:22-258](file://app/Services/ItemRequestService.php#L22-L258)
- [ItemRequestPdfController.php:11-18](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L18)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)

## Detailed Component Analysis

### ItemRequestResource
Responsibilities:
- Displays requests with status badges and counts
- Provides advanced date range filtering with visual indicators
- Implements comprehensive bulk approval capabilities
- Validates warehouse settings before enabling approval
- Integrates real-time inventory calculations with stock availability
- Populates approval defaults with available stock and mapped items
- Updates request and line statuses after decisions

Key behaviors:
- Navigation badge shows pending count
- Advanced date range filtering with 'from' and 'until' date pickers
- Period preset filter for common time ranges (today, last 7 days, last 30 days, this month)
- Visual filter indicators showing active filter states
- Bulk approval action processes multiple requests simultaneously
- Real-time inventory balance calculations during approval
- Enhanced modal width (SixExtraLarge) for better content display
- Optimized column layouts for different contexts (single vs bulk approval)

**Updated** Enhanced with advanced date range filtering, comprehensive bulk approval capabilities, real-time inventory calculations, and improved UI/UX with visual filter indicators and optimized column layouts.

```mermaid
flowchart TD
Start([Approve Action]) --> CheckSettings["Check warehouse settings configured?"]
CheckSettings --> |No| ShowTooltip["Show tooltip to configure settings"]
CheckSettings --> |Yes| LoadDefaults["Load approval line defaults<br/>with requested qty and available stock"]
LoadDefaults --> Modal["Render approval modal with repeater<br/>(SixExtraLarge width)"]
Modal --> Validate["Validate per-line decisions"]
Validate --> |Invalid| Halt["Halt and show error notification"]
Validate --> |Valid| CallService["Call ItemRequestService.approve()"]
CallService --> UpdateState["Refresh request fields"]
UpdateState --> Notify["Send success notification"]
Notify --> End([Done])
```

**Diagram sources**
- [ItemRequestResource.php:274-329](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L274-L329)
- [ItemRequestResource.php:376-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L376-L446)

**Section sources**
- [ItemRequestResource.php:69-86](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L69-L86)
- [ItemRequestResource.php:153-272](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L153-L272)
- [ItemRequestResource.php:274-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L274-L446)
- [ItemRequestResource.php:448-544](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L448-L544)
- [ItemRequestResource.php:564-603](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L564-L603)
- [ItemRequestResource.php:612-695](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L612-L695)
- [ItemRequestResource.php:714-758](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L714-L758)
- [ItemRequestResource.php:767-795](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L767-L795)

### Advanced Date Range Filtering
**New Section** The ItemRequestResource now features sophisticated date range filtering with visual indicators:

Key features:
- **Date Range Filter**: Custom filter component with 'from' and 'until' date pickers
- **Visual Filter Indicators**: Dynamic indicator display showing active filter states
- **Period Preset Filter**: Quick access to common time ranges (today, last 7 days, last 30 days, this month)
- **Flexible Query Building**: Supports open-ended date ranges and combined filters

Implementation details:
- Custom `whereCreatedBetween` method handles date range queries
- `applyRequestPeriod` method processes preset time periods
- `indicateUsing` callback generates visual filter indicators
- Carbon library used for date formatting and manipulation

```mermaid
flowchart TD
FilterInput[Date Range Input] --> ValidateDates["Validate date inputs"]
ValidateDates --> BuildQuery["Build query with whereCreatedBetween"]
BuildQuery --> ApplyPreset{"Apply period preset?"}
ApplyPreset --> |Yes| CalculateRange["Calculate date range from preset"]
ApplyPreset --> |No| UseCustomRange["Use custom date range"]
CalculateRange --> ExecuteQuery["Execute filtered query"]
UseCustomRange --> ExecuteQuery
ExecuteQuery --> DisplayIndicators["Display visual filter indicators"]
```

**Diagram sources**
- [ItemRequestResource.php:219-247](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L219-L247)
- [ItemRequestResource.php:767-795](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L767-L795)

**Section sources**
- [ItemRequestResource.php:219-247](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L219-L247)
- [ItemRequestResource.php:767-795](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L767-L795)

### Comprehensive Bulk Approval Capabilities
**New Section** The system now supports processing multiple item requests simultaneously with intelligent quantity distribution:

Key capabilities:
- **Multi-Request Processing**: Process multiple pending requests in a single operation
- **Intelligent Quantity Distribution**: Automatically distributes approved quantities across requests based on creation order
- **Same Item Consolidation**: Groups identical items across requests for unified approval decisions
- **Error Handling**: Gracefully handles partial failures while processing valid requests
- **Real-time Inventory Validation**: Checks stock availability before processing

Implementation highlights:
- `bulkApprovalRowDefaults` method consolidates items across requests
- `distributeApprovalRow` method intelligently distributes quantities
- Transaction-based processing ensures data consistency
- Comprehensive error reporting for failed requests

```mermaid
flowchart TD
SelectRequests[Select Multiple Requests] --> GroupItems["Group identical items across requests"]
GroupItems --> CalculateTotals["Calculate total requested quantities"]
CalculateTotals --> CheckInventory["Check available inventory"]
CheckInventory --> DistributeQty["Distribute approved quantities by request date"]
DistributeQty --> ProcessEach["Process each request individually"]
ProcessEach --> HandleErrors["Handle partial failures"]
HandleErrors --> ReportResults["Report processing results"]
```

**Diagram sources**
- [ItemRequestResource.php:376-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L376-L446)
- [ItemRequestResource.php:612-695](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L612-L695)
- [ItemRequestResource.php:714-758](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L714-L758)

**Section sources**
- [ItemRequestResource.php:376-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L376-L446)
- [ItemRequestResource.php:612-695](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L612-L695)
- [ItemRequestResource.php:714-758](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L714-L758)

### Enhanced UI/UX Improvements
**New Section** Significant improvements to the user interface and experience:

Key enhancements:
- **Expanded Modal Width**: Single approval modal uses SixExtraLarge width for better content display
- **Optimized Column Layouts**: Different column widths for single vs bulk approval contexts
- **TextEntry Components**: Refactored form schema using TextEntry components for consistent display
- **Autosize Functionality**: Rejection notes use Textarea with autosize for better UX
- **Visual Filter Indicators**: Active filters display clear visual feedback

Implementation details:
- Modal width set to `Width::SixExtraLarge` for single approval actions
- Column widths optimized for different contexts (e.g., Barang 28%, Diminta 9%, Stok asal 12%)
- TextEntry components used for read-only display fields like item labels and quantities
- Textarea with `autosize()` method for rejection notes to automatically adjust height

```mermaid
flowchart TD
UIEnhancement[UI Enhancement] --> ModalWidth[Modal Width Expansion]
UIEnhancement --> ColumnLayout[Column Layout Optimization]
UIEnhancement --> TextEntry[TextEntry Components]
UIEnhancement --> Autosize[Autosize Functionality]
ModalWidth --> SixXL[SixExtraLarge Width]
ColumnLayout --> OptimizedCols[Optimized Column Percentages]
TextEntry --> ConsistentDisplay[Consistent Display Format]
Autosize --> BetterUX[Improved User Experience]
```

**Diagram sources**
- [ItemRequestResource.php:288-288](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L288-L288)
- [ItemRequestResource.php:483-498](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L483-L498)
- [ItemRequestResource.php:504-519](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L504-L519)
- [ItemRequestResource.php:529-535](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L529-L535)

**Section sources**
- [ItemRequestResource.php:288-288](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L288-L288)
- [ItemRequestResource.php:483-498](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L483-L498)
- [ItemRequestResource.php:504-519](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L504-L519)
- [ItemRequestResource.php:529-535](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L529-L535)

### Real-time Inventory Calculations
**New Section** Advanced inventory calculation system integrated into the approval workflow:

Key features:
- **Live Stock Availability**: Real-time checking of inventory balances during approval
- **Smart Defaults**: Automatic approval state based on available stock
- **Visual Feedback**: Clear indication of stock availability in approval interface
- **Validation Rules**: Prevents approval when insufficient stock exists

Implementation details:
- `approvalLineDefaults` method calculates available stock for each line item
- `bulkApprovalRowDefaults` method aggregates inventory across multiple requests
- InventoryBalance model queried for current stock levels
- Number formatting applied for consistent display across locales

```mermaid
flowchart TD
LoadRequest[Load Request Lines] --> GetWarehouseId["Get origin warehouse ID"]
GetWarehouseId --> QueryInventory["Query inventory balances"]
QueryInventory --> CalculateAvailable["Calculate available quantities"]
CalculateAvailable --> SetDefaults["Set approval defaults"]
SetDefaults --> ValidateConstraints["Validate approval constraints"]
ValidateConstraints --> DisplayInterface["Display approval interface"]
```

**Diagram sources**
- [ItemRequestResource.php:564-603](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L564-L603)
- [ItemRequestResource.php:637-642](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L637-L642)

**Section sources**
- [ItemRequestResource.php:564-603](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L564-L603)
- [ItemRequestResource.php:637-642](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L637-L642)

### LinesRelationManager
Responsibilities:
- Shows request line items with mapped item names, manual names, quantities, and approval status
- Allows mapping an unmapped line to an internal item via InfiniteSelect
- Filters by mapping status

Key behaviors:
- Loads base unit of measure for display
- Edit action opens modal to select internal item
- Approval status columns reflect per-line decisions

```mermaid
classDiagram
class LinesRelationManager {
+table(table)
+recordActions()
}
class ItemRequestLine {
+approval_status
+approved_quantity
+rejection_note
+is_mapped
}
LinesRelationManager --> ItemRequestLine : "manages"
```

**Diagram sources**
- [LinesRelationManager.php:23-111](file://app/Filament/Resources/ItemRequests/RelationManagers/LinesRelationManager.php#L23-L111)
- [ItemRequestLine.php:21-80](file://app/Models/ItemRequestLine.php#L21-L80)

**Section sources**
- [LinesRelationManager.php:23-111](file://app/Filament/Resources/ItemRequests/RelationManagers/LinesRelationManager.php#L23-L111)

### ExternalItemMappingResource
Responsibilities:
- Configure mappings between external variants and internal items
- Provide quick selection of variants from external API
- Track active/inactive mappings and synced unit counts

Key behaviors:
- Uses ExternalBarangApiService to fetch available variants
- Auto-fills external variant fields when a variant is selected
- Links to internal Item via InfiniteSelect
- Table shows counts of synced barang records

```mermaid
classDiagram
class ExternalItemMappingResource {
+form(schema)
+table(table)
}
class ExternalBarangApiService {
+fetchAvailableVariants()
}
class ExternalItemMapping {
+external_variant_id
+external_variant_code
+item_id
+is_active
}
ExternalItemMappingResource --> ExternalBarangApiService : "uses"
ExternalItemMappingResource --> ExternalItemMapping : "manages"
```

**Diagram sources**
- [ExternalItemMappingResource.php:48-213](file://app/Filament/Resources/ExternalItemMappings/ExternalItemMappingResource.php#L48-L213)
- [ExternalBarangApiService.php:124-165](file://app/Services/ExternalBarangApiService.php#L124-L165)
- [ExternalItemMapping.php:23-49](file://app/Models/ExternalItemMapping.php#L23-L49)

**Section sources**
- [ExternalItemMappingResource.php:48-213](file://app/Filament/Resources/ExternalItemMappings/ExternalItemMappingResource.php#L48-L213)

### ExternalSyncedBarangResource
Responsibilities:
- Display synchronized external units with status, warehouse, and movement ID
- Filter by warehouse and external status

Key behaviors:
- Read-only resource with sortable columns
- Status badges map external statuses to colors

```mermaid
classDiagram
class ExternalSyncedBarangResource {
+table(table)
}
class ExternalSyncedBarang {
+kode_barang
+status
+warehouse_id
+inventory_movement_id
+synced_at
}
ExternalSyncedBarangResource --> ExternalSyncedBarang : "displays"
```

**Diagram sources**
- [ExternalSyncedBarangResource.php:39-97](file://app/Filament/Resources/ExternalSyncedBarangs/ExternalSyncedBarangResource.php#L39-L97)
- [ExternalSyncedBarang.php:23-62](file://app/Models/ExternalSyncedBarang.php#L23-L62)

**Section sources**
- [ExternalSyncedBarangResource.php:39-97](file://app/Filament/Resources/ExternalSyncedBarangs/ExternalSyncedBarangResource.php#L39-L97)

### Approval Process Orchestration (ItemRequestService)
Responsibilities:
- Approve or reject requests with strict validation
- Transfer stock for approved lines
- Resolve overall request status based on line decisions

Approval flow:
- Locks request and lines for concurrency safety
- Validates warehouse settings and active warehouses
- Ensures all lines have decisions
- Validates per-line approval quantity constraints
- Transfers stock via StockMovementService when applicable
- Updates line statuses and request status

```mermaid
flowchart TD
S([approve(entry)]) --> Lock["Lock request and lines"]
Lock --> EnsurePending["Ensure request is pending"]
EnsurePending --> Settings["Load ItemRequestSetting"]
Settings --> ValidateWarehouses["Validate origin/destination warehouses"]
ValidateWarehouses --> LoadLines["Load lines with items"]
LoadLines --> BuildDecisions["Build decisions map"]
BuildDecisions --> ValidateDecisions["Validate decisions present"]
ValidateDecisions --> ForEachLine{"For each line"}
ForEachLine --> |Rejected| ValidateRejectionNote["Validate rejection note"]
ForEachLine --> |Approved| ValidateQuantity["Validate approved quantity > 0 and <= requested"]
ValidateQuantity --> CollectApproved["Collect approved items"]
CollectApproved --> TransferStock["Transfer stock if any approved"]
TransferStock --> UpdateLines["Update line statuses and notes"]
UpdateLines --> ResolveStatus["Resolve request status"]
ResolveStatus --> SaveRequest["Save request updates"]
SaveRequest --> E([return updated request])
```

**Diagram sources**
- [ItemRequestService.php:22-186](file://app/Services/ItemRequestService.php#L22-L186)
- [ItemRequestService.php:227-239](file://app/Services/ItemRequestService.php#L227-L239)

**Section sources**
- [ItemRequestService.php:22-258](file://app/Services/ItemRequestService.php#L22-L258)

### PDF Generation Integration
Responsibilities:
- Generate downloadable PDF for a given request
- Use DomPDF to render Blade template

Flow:
- Controller loads request with relationships
- Renders PDF view and streams file download

```mermaid
sequenceDiagram
participant Client as "Client"
participant Controller as "ItemRequestPdfController"
participant Pdf as "DomPDF"
participant View as "pdf.item-request.blade"
Client->>Controller : GET /item-requests/{id}/pdf
Controller->>Controller : loadMissing(division, lines.item.baseUom)
Controller->>Pdf : loadView("pdf.item-request", data)
Pdf->>View : render template
Pdf-->>Client : stream PDF file
```

**Diagram sources**
- [ItemRequestPdfController.php:11-18](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L18)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)

**Section sources**
- [ItemRequestPdfController.php:11-18](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L18)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)

### Request Submission Form (Livewire)
Responsibilities:
- Allow users to create item requests with multiple lines
- Support selecting internal items or entering manual names
- Prevent duplicate items within a single request
- Persist request and lines in a transaction

Key behaviors:
- Dynamic line add/remove
- Validation rules ensure required fields and valid quantities
- After submission, displays confirmation and optional PDF link

```mermaid
flowchart TD
Start([Submit]) --> Validate["Validate requester, division, lines"]
Validate --> DuplicateCheck["Check duplicates across lines"]
DuplicateCheck --> |Duplicate| Error["Add validation error"]
DuplicateCheck --> |Unique| Transaction["Begin DB transaction"]
Transaction --> CreateRequest["Create ItemRequest"]
CreateRequest --> CreateLines["Create ItemRequestLine(s)"]
CreateLines --> Commit["Commit transaction"]
Commit --> Success["Set submitted flags and code"]
Success --> End([Done])
```

**Diagram sources**
- [ItemRequestForm.php:95-152](file://app/Livewire/ItemRequestForm.php#L95-L152)
- [ItemRequestForm.php:174-208](file://app/Livewire/ItemRequestForm.php#L174-L208)

**Section sources**
- [ItemRequestForm.php:95-152](file://app/Livewire/ItemRequestForm.php#L95-L152)
- [ItemRequestForm.php:174-208](file://app/Livewire/ItemRequestForm.php#L174-L208)

### External System Integration and Data Synchronization
Responsibilities:
- Fetch external variants and details via ExternalBarangApiService
- Map external variants to internal items using ExternalItemMapping
- Sync finished goods into inventory via ExternalBarangSyncService
- Expose sync metrics and unmapped variants via console command

Key flows:
- API service calls external endpoints with configurable base URL and timeout
- Sync service paginates results, applies filters, skips excluded statuses and duplicates
- Records inventory movements and creates ExternalSyncedBarang records
- Command prints summary and unmapped variant list

```mermaid
sequenceDiagram
participant Cmd as "SyncExternalBarangCommand"
participant Sync as "ExternalBarangSyncService"
participant Api as "ExternalBarangApiService"
participant Mapping as "ExternalItemMapping"
participant Movement as "StockMovementService"
participant DB as "ExternalSyncedBarang"
Cmd->>Sync : sync(warehouse, options)
Sync->>Api : getBarangList(page, limit, filters)
Api-->>Sync : {data, meta}
Sync->>Mapping : load active mappings
loop For each unit
Sync->>Sync : skip excluded statuses and duplicates
Sync->>Sync : resolve date
Sync->>Movement : record IN_PRODUCTION movement
Movement-->>Sync : movement id
Sync->>DB : create synced barang record
end
Sync-->>Cmd : result metrics
```

**Diagram sources**
- [ExternalBarangApiService.php:33-188](file://app/Services/ExternalBarangApiService.php#L33-L188)
- [ExternalBarangSyncService.php:40-242](file://app/Services/ExternalBarangSyncService.php#L40-L242)
- [SyncExternalBarangCommand.php:33-88](file://app/Console/Commands/SyncExternalBarangCommand.php#L33-L88)

**Section sources**
- [ExternalBarangApiService.php:33-188](file://app/Services/ExternalBarangApiService.php#L33-L188)
- [ExternalBarangSyncService.php:40-242](file://app/Services/ExternalBarangSyncService.php#L40-L242)
- [SyncExternalBarangCommand.php:33-88](file://app/Console/Commands/SyncExternalBarangCommand.php#L33-L88)

## Dependency Analysis
Relationships among core entities and resources:

```mermaid
erDiagram
ITEM_REQUEST ||--o{ ITEM_REQUEST_LINE : "has many"
ITEM_REQUEST ||--|| ITEM_REQUEST_SETTING : "uses"
ITEM_REQUEST ||--o{ INVENTORY_MOVEMENT : "references"
ITEM_REQUEST_LINE ||--|| ITEM : "maps to"
EXTERNAL_ITEM_MAPPING ||--o{ EXTERNAL_SYNCED_BARANG : "produces"
EXTERNAL_ITEM_MAPPING ||--|| ITEM : "maps to"
EXTERNAL_SYNCED_BARANG ||--|| WAREHOUSE : "received at"
EXTERNAL_SYNCED_BARANG ||--|| INVENTORY_MOVEMENT : "records"
```

**Diagram sources**
- [ItemRequest.php:75-108](file://app/Models/ItemRequest.php#L75-L108)
- [ItemRequestLine.php:55-68](file://app/Models/ItemRequestLine.php#L55-L68)
- [ExternalItemMapping.php:39-47](file://app/Models/ExternalItemMapping.php#L39-L47)
- [ExternalSyncedBarang.php:42-60](file://app/Models/ExternalSyncedBarang.php#L42-L60)

**Section sources**
- [ItemRequest.php:75-108](file://app/Models/ItemRequest.php#L75-L108)
- [ItemRequestLine.php:55-68](file://app/Models/ItemRequestLine.php#L55-L68)
- [ExternalItemMapping.php:39-47](file://app/Models/ExternalItemMapping.php#L39-L47)
- [ExternalSyncedBarang.php:42-60](file://app/Models/ExternalSyncedBarang.php#L42-L60)

## Performance Considerations
- Concurrency control: Approval uses row-level locking to prevent race conditions during stock transfer and status updates.
- Pagination and limits: External sync respects page size and can iterate all pages; default limit capped to avoid large payloads.
- Query optimization: Relations are preloaded where needed (e.g., lines with item base unit) to reduce N+1 queries.
- Validation early exit: Invalid inputs halt processing early to minimize unnecessary work.
- UI performance: Enhanced modal width and optimized column layouts improve rendering performance for large datasets.
- **New**: Bulk approval operations process multiple requests efficiently with intelligent grouping and distribution algorithms.
- **New**: Date range filtering uses optimized database queries with proper indexing for fast response times.

## Troubleshooting Guide
Common issues and resolutions:
- Approval disabled due to missing warehouse settings:
  - Ensure ItemRequestSetting has both origin and destination warehouses configured.
  - Resource disables approve action and shows tooltip guidance.
- Rejection note required:
  - When rejecting lines or entire requests, provide a reason; otherwise validation fails.
- Unmapped items cannot be approved:
  - Map request lines to internal items via LinesRelationManager before approval.
- External sync reports unmapped variants:
  - Configure ExternalItemMapping for the reported external variant IDs.
- External API connectivity errors:
  - Verify base URL and timeout configuration; check logs for connection errors.
- Approval modal display issues:
  - The enhanced SixExtraLarge modal width should accommodate all content properly.
  - Column widths are optimized for better readability on various screen sizes.
- **New**: Date range filter not working:
  - Verify date format matches expected pattern (YYYY-MM-DD).
  - Check that both 'from' and 'until' dates are properly formatted.
- **New**: Bulk approval not processing all requests:
  - Ensure all selected requests are in pending status.
  - Check inventory availability for all items being approved.
- **New**: Visual filter indicators not displaying:
  - Verify that filter values are properly set in the filter state.
  - Check browser console for JavaScript errors affecting indicator display.

**Section sources**
- [ItemRequestResource.php:274-285](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L274-L285)
- [ItemRequestService.php:92-105](file://app/Services/ItemRequestService.php#L92-L105)
- [ItemRequestService.php:112-116](file://app/Services/ItemRequestService.php#L112-L116)
- [ExternalBarangSyncService.php:121-140](file://app/Services/ExternalBarangSyncService.php#L121-L140)
- [ExternalBarangApiService.php:42-54](file://app/Services/ExternalBarangApiService.php#L42-L54)
- [ItemRequestResource.php:288-288](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L288-L288)
- [ItemRequestResource.php:219-247](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L219-L247)

## Conclusion
The request management resources provide a robust workflow for submitting, approving, and documenting item requests, while integrating seamlessly with external production systems. The recent enhancements significantly expand the system's capabilities with advanced date range filtering featuring visual indicators, comprehensive bulk approval functionality for processing multiple requests simultaneously, real-time inventory calculations with stock availability validation, and improved UI/UX with expanded modals, optimized column layouts, and enhanced interactive elements. These improvements enable administrators to efficiently manage high volumes of item requests while maintaining data integrity and providing excellent user experience. Approval logic ensures data integrity and accurate stock transfers, and external synchronization keeps inventory aligned with production output. Administrators can manage mappings and monitor sync outcomes through dedicated Filament resources and console tools.