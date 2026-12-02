# Document Generation

<cite>
**Referenced Files in This Document**
- [ItemRequestForm.php](file://app/Livewire/ItemRequestForm.php)
- [item-request-form.blade.php](file://resources/views/livewire/item-request-form.blade.php)
- [item-request-preview.blade.php](file://resources/views/livewire/partials/item-request-preview.blade.php)
- [ItemRequest.php](file://app/Models/ItemRequest.php)
- [ItemRequestLine.php](file://app/Models/ItemRequestLine.php)
- [DeliveryPdfController.php](file://app/Http/Controllers/DeliveryPdfController.php)
- [delivery-note.blade.php](file://resources/views/pdf/delivery-note.blade.php)
- [document.blade.php](file://resources/views/deliveries/document.blade.php)
- [document.blade.php](file://resources/views/item-requests/document.blade.php)
- [Delivery.php](file://app/Models/Delivery.php)
- [DeliveryLine.php](file://app/Models/DeliveryLine.php)
- [AdminPanelProvider.php](file://app/Providers/Filament/AdminPanelProvider.php)
- [web.php](file://routes/web.php)
- [2026_11_19_000007_create_item_requests_table.php](file://database/migrations/2026_11_19_000007_create_item_requests_table.php)
- [2026_11_19_000008_create_item_request_lines_table.php](file://database/migrations/2026_11_19_000008_create_item_request_lines_table.php)
- [brand-logo.blade.php](file://resources/views/filament/partials/brand-logo.blade.php)
- [auth-lockup.blade.php](file://resources/views/filament/partials/auth-lockup.blade.php)
- [ItemRequestFormTest.php](file://tests/Feature/ItemRequestFormTest.php)
- [ItemRequestPdfTest.php](file://tests/Feature/ItemRequestPdfTest.php)
- [DeliveryPdfTest.php](file://tests/Feature/DeliveryPdfTest.php)
</cite>

## Update Summary
**Changes Made**
- Updated document generation templates with new RSV Core System branding integration
- Added documentation for smart logo selection logic that switches between print-optimized and screen-optimized logos based on output mode
- Enhanced delivery note template with professional RSV Core System logo integration
- Updated item request document template with conditional logo rendering for PDF vs preview modes
- Added comprehensive coverage of brand asset management and logo optimization strategies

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
This document explains the Document Generation module covering two primary PDF generation capabilities: item requests and delivery notes. The system provides comprehensive PDF generation using the Barryvdh DomPDF package with professional Blade templates, supporting:

- **Item Request PDFs**: Public-facing item request forms with live preview and signed PDF generation
- **Delivery Note PDFs**: Professional shipping documents for shipped deliveries with authenticated access
- **Consistent Quantity Formatting**: Centralized `formattedQuantity()` methods across all models for localized number presentation
- **Professional Templates**: A4-formatted documents with proper styling, headers, and signature blocks
- **RSV Core System Branding**: Smart logo selection logic for print-optimized vs screen-optimized versions based on output mode (PDF vs preview)
- **Security**: Signed URLs for public item requests and authentication for delivery notes

The system supports:
- Public item request submission without authentication
- Live search and selection of master items or manual item names
- Signed, shareable PDF links for item requests
- Authenticated delivery note generation for shipped orders
- Approval status tracking at both request and line levels
- **Enhanced quantity formatting with consistent localization support across all display contexts**
- **Intelligent logo selection for optimal print quality and screen display**

## Project Structure
The feature spans Livewire components, Eloquent models, controllers, Blade views, routes, database migrations, and tests across two main PDF generation systems with integrated RSV Core System branding.

```mermaid
graph TB
subgraph "Item Request System"
User["User"] --> ItemRoute["Web Route<br/>/permintaan-barang"]
ItemRoute --> ItemLivewire["Livewire ItemRequestForm"]
ItemLivewire --> ItemView["Blade Form View"]
ItemLivewire --> ItemModels["ItemRequest + ItemRequestLine Models"]
ItemLivewire --> ItemSuccess["Success View + Preview"]
ItemSuccess --> ItemPdfRoute["Signed PDF Route"]
ItemPdfRoute --> ItemController["ItemRequestPdfController"]
ItemController --> ItemPdfView["PDF Blade Template"]
ItemPdfView --> ItemSharedDoc["Shared Document Template<br/>with Smart Logo Selection"]
end
subgraph "Delivery Note System"
Admin["Admin User"] --> AdminRoute["Filament Route<br/>/admin/pengiriman/{id}/surat-jalan"]
AdminRoute --> AdminAuth["Authentication Check"]
AdminAuth --> DeliveryController["DeliveryPdfController"]
DeliveryController --> DeliveryPdfView["Delivery PDF Template"]
DeliveryPdfView --> DeliveryDoc["Shared Delivery Document<br/>with RSV Branding"]
end
ItemSharedDoc --> SharedDoc["Shared Document Template"]
DeliveryDoc --> SharedDoc
SharedDoc --> BrandAssets["RSV Core System Brand Assets"]
```

**Diagram sources**
- [web.php:11-17](file://routes/web.php#L11-L17)
- [AdminPanelProvider.php:67-70](file://app/Providers/Filament/AdminPanelProvider.php#L67-L70)
- [ItemRequestForm.php:20-22](file://app/Livewire/ItemRequestForm.php#L20-L22)
- [DeliveryPdfController.php:11-20](file://app/Http/Controllers/DeliveryPdfController.php#L11-L20)
- [document.blade.php:4-7](file://resources/views/item-requests/document.blade.php#L4-L7)

**Section sources**
- [web.php:11-17](file://routes/web.php#L11-L17)
- [AdminPanelProvider.php:67-70](file://app/Providers/Filament/AdminPanelProvider.php#L67-L70)

## Core Components
The document generation system consists of two parallel PDF generation architectures with integrated RSV Core System branding:

### Item Request System
- **Livewire component** `ItemRequestForm` provides the public form, validation, live search, submission, success state, and PDF link generation
- **Model** `ItemRequest` represents the request header, including requester, division, notes, status, and approval metadata
- **Model** `ItemRequestLine` represents each requested item, including mapped or manual item names, quantity, and line-level approval data
- **Controller** `ItemRequestPdfController` renders the shared document template into an A4 PDF using DomPDF
- **Blade templates** include the interactive form view, preview partial, PDF wrapper, and shared document layout with smart logo selection

### Delivery Note System
- **Controller** `DeliveryPdfController` handles authenticated delivery note PDF generation
- **Model** `Delivery` represents shipping records with status management (draft, shipped, cancelled)
- **Model** `DeliveryLine` represents individual items in shipments with quantity formatting
- **Blade templates** provide professional A4-formatted delivery documents with company letterhead, item tables, signature blocks, and RSV Core System branding

Key responsibilities:
- Input handling and validation: `ItemRequestForm`
- Data persistence and relationships: `ItemRequest`, `ItemRequestLine`, `Delivery`, `DeliveryLine`
- **Consistent quantity formatting**: `ItemRequestLine::formattedQuantity()` and `DeliveryLine::formattedQuantity()`
- **Smart logo selection**: Conditional rendering of print-optimized vs screen-optimized logos based on output mode
- PDF rendering: Controllers and their respective Blade templates
- Shared document layouts: Both systems use reusable template patterns with integrated branding

**Updated** Both document templates now implement intelligent logo selection logic that automatically chooses the appropriate RSV Core System logo variant based on whether the output is for PDF printing or screen preview.

**Section sources**
- [ItemRequestForm.php:20-49](file://app/Livewire/ItemRequestForm.php#L20-L49)
- [ItemRequest.php:26-83](file://app/Models/ItemRequest.php#L26-L83)
- [ItemRequestLine.php:21-63](file://app/Models/ItemRequestLine.php#L21-L63)
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)
- [Delivery.php:25-119](file://app/Models/Delivery.php#L25-L119)
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)

## Architecture Overview
The end-to-end flow connects user interaction with server-side processing and output generation for both item requests and delivery notes, featuring intelligent logo selection for optimal output quality.

```mermaid
sequenceDiagram
participant Browser as "Browser"
participant WebRoute as "Web Route"
participant FilamentRoute as "Filament Route"
participant ItemLivewire as "ItemRequestForm"
participant DeliveryController as "DeliveryPdfController"
participant DB as "Database"
participant PDF as "DomPDF"
Note over Browser : Item Request Flow
Browser->>WebRoute : GET /permintaan-barang
WebRoute->>ItemLivewire : Render form
ItemLivewire-->>Browser : HTML form + live search
Browser->>ItemLivewire : Submit form
ItemLivewire->>DB : Create ItemRequest + lines
ItemLivewire-->>Browser : Success state + signed PDF URL
Browser->>WebRoute : GET /permintaan-barang/{id}/pdf (signed)
WebRoute->>ItemController : Resolve ItemRequest
ItemController->>PDF : Load shared document template
PDF->>PDF : Select logo based on mode (PDF vs preview)
PDF-->>Browser : Streamed PDF file with optimized logo
Note over Browser : Delivery Note Flow
Admin->>FilamentRoute : GET /admin/pengiriman/{id}/surat-jalan
FilamentRoute->>DeliveryController : Check auth + delivery status
DeliveryController->>DB : Load delivery with relations
DeliveryController->>PDF : Load delivery note template
PDF->>PDF : Apply RSV Core System branding
PDF-->>Admin : Streamed delivery note PDF with professional logo
```

**Diagram sources**
- [web.php:11-17](file://routes/web.php#L11-L17)
- [AdminPanelProvider.php:67-70](file://app/Providers/Filament/AdminPanelProvider.php#L67-L70)
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [DeliveryPdfController.php:11-20](file://app/Http/Controllers/DeliveryPdfController.php#L11-L20)
- [document.blade.php:4-7](file://resources/views/item-requests/document.blade.php#L4-L7)

## Detailed Component Analysis

### Item Request System

#### Livewire Component: ItemRequestForm
Responsibilities:
- Manages form fields: requester name, division, note, and dynamic lines
- Provides add/remove line actions
- Supports selecting a master item or entering a manual item name
- Validates inputs and prevents duplicates across selected and manual entries
- Persists the request and lines inside a database transaction
- Generates a success state with a signed PDF URL and share message
- Loads divisions and active items for dropdowns and live search

Important behaviors:
- Mount initializes one empty line
- Add/remove lines maintain array integrity and ensure at least one line exists
- Selecting an item clears manual query and resets validation for that line
- Custom validator checks:
  - Each line must have either a selected item or a manual name
  - Duplicate items are rejected by resolved ID or normalized manual name
- Submission creates the request and lines, then sets submitted flags and IDs
- Render prepares:
  - Active divisions
  - Active items with base unit of measure
  - Per-line search results when a manual query is present
  - Submitted request details and a temporary signed PDF URL
  - Share message text for WhatsApp integration using formatted quantities

Validation rules:
- Requester name required, max length
- Division required and must be active
- Note optional with max length
- Lines required array with minimum one entry
- Each line:
  - Either valid active item ID or manual name
  - Quantity required, numeric, greater than zero
  - Optional note with max length

Live search:
- Searches active items by name or code
- Limits results and includes base UOM
- Escapes special characters to prevent SQL-like injection patterns

Success flow:
- After successful submission, the view shows ticket number, preview, download button, and share button
- The preview includes the shared document template in preview mode
- The PDF URL is generated with a short expiration window
- **Share messages use formatted quantities for consistent presentation**

```mermaid
flowchart TD
Start(["Submit"]) --> Validate["Validate form + custom duplicate check"]
Validate --> Valid{"Valid?"}
Valid --> |No| ShowErrors["Show validation errors"]
Valid --> |Yes| BeginTx["Begin DB transaction"]
BeginTx --> CreateRequest["Create ItemRequest"]
CreateRequest --> ForEachLine["For each line"]
ForEachLine --> ResolveItem["Resolve item_id or manual name"]
ResolveItem --> CreateLine["Create ItemRequestLine"]
CreateLine --> NextLine{"More lines?"}
NextLine --> |Yes| ForEachLine
NextLine --> |No| CommitTx["Commit transaction"]
CommitTx --> SetSuccess["Set submitted flags + code + id"]
SetSuccess --> End(["Render success view"])
```

**Diagram sources**
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [ItemRequestForm.php:174-208](file://app/Livewire/ItemRequestForm.php#L174-L208)
- [ItemRequestForm.php:264-303](file://app/Livewire/ItemRequestForm.php#L264-L303)

**Section sources**
- [ItemRequestForm.php:20-49](file://app/Livewire/ItemRequestForm.php#L20-L49)
- [ItemRequestForm.php:51-84](file://app/Livewire/ItemRequestForm.php#L51-L84)
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [ItemRequestForm.php:174-208](file://app/Livewire/ItemRequestForm.php#L174-L208)
- [ItemRequestForm.php:210-261](file://app/Livewire/ItemRequestForm.php#L210-L261)
- [ItemRequestForm.php:264-303](file://app/Livewire/ItemRequestForm.php#L264-L303)

#### Blade Templates: Web Display, Preview, and Smart Logo Integration
- Main form view:
  - Displays sections for requester data and item lines
  - Uses Livewire directives for two-way binding, validation messages, and actions
  - Supports adding/removing lines and live search dropdowns
  - Includes anti-spam honeypot field
  - Shows success confirmation with ticket number, preview, PDF download, and share options
  - **Displays formatted quantities using the new `formattedQuantity()` method**
- Preview partial:
  - Wraps the shared document template in a scrollable container for preview mode
- **Smart Logo Selection**: The shared document template implements intelligent logo selection logic that automatically chooses between print-optimized and screen-optimized RSV Core System logos based on the output mode

**Updated** The item request document template now features smart logo selection that uses `rsv-core-system-mark-print.svg` for PDF output and `rsv-core-system-mark-on-light.svg` for screen preview, ensuring optimal quality for each use case.

Key interactions:
- Typing in the item query triggers debounced live search
- Selecting a result updates the line's selected item and hides manual input
- Clearing selection restores manual input mode
- Submitting validates and persists data, then switches to success view

**Updated** All quantity displays now use the centralized `formattedQuantity()` method for consistent formatting across web and PDF outputs.

**Section sources**
- [item-request-form.blade.php:179-582](file://resources/views/livewire/item-request-form.blade.php#L179-L582)
- [item-request-preview.blade.php:1-4](file://resources/views/livewire/partials/item-request-preview.blade.php#L1-L4)
- [document.blade.php:4-7](file://resources/views/item-requests/document.blade.php#L4-L7)

#### Models: ItemRequest and ItemRequestLine
ItemRequest:
- Fillable fields include code, requester_name, division_id, note, status, warehouse identifiers, and approval metadata
- Status constants define pending, processing, completed, partial, and rejected states
- Casts approved_at and rejected_at as datetime
- Automatically generates a human-readable code after creation
- Relationships:
  - BelongsTo Division
  - HasMany lines
  - HasMany inventory movements
  - BelongsTo Warehouse and destination warehouse
  - BelongsTo approver and rejecter users
- Helper methods determine current status and provide label mapping

ItemRequestLine:
- Fillable fields include request foreign key, optional mapped item, manual name, quantity, approval status, approved quantity, rejection note, and note
- Casts quantities as decimal values
- Approval status constants define pending, approved, and rejected
- Relationships:
  - BelongsTo ItemRequest
  - BelongsTo Item when mapped
- Helpers:
  - Determines if the line is mapped to a master item
  - Checks approval and rejection states
  - **Provides formatted quantity display with localization support**

**Updated** The `ItemRequestLine` model now includes a new `formattedQuantity()` method that uses Laravel's `Number::format()` helper for consistent, localized quantity formatting.

```mermaid
classDiagram
class ItemRequest {
+string code
+string requester_name
+integer division_id
+text note
+string status
+datetime approved_at
+datetime rejected_at
+division()
+lines()
+movements()
+warehouse()
+destinationWarehouse()
+approver()
+rejecter()
+isPending()
+isCompleted()
+isPartiallyApproved()
+isRejected()
}
class ItemRequestLine {
+integer item_request_id
+uuid item_id
+string requested_item_name
+decimal quantity
+string approval_status
+decimal approved_quantity
+string rejection_note
+string note
+request()
+item()
+getIsMappedAttribute()
+isApproved()
+isRejected()
+formattedQuantity() string
}
ItemRequest "1" --> "many" ItemRequestLine : "hasMany"
```

**Diagram sources**
- [ItemRequest.php:12-83](file://app/Models/ItemRequest.php#L12-L83)
- [ItemRequest.php:100-133](file://app/Models/ItemRequest.php#L100-L133)
- [ItemRequestLine.php:11-79](file://app/Models/ItemRequestLine.php#L11-L79)
- [ItemRequestLine.php:76-79](file://app/Models/ItemRequestLine.php#L76-L79)

**Section sources**
- [ItemRequest.php:12-83](file://app/Models/ItemRequest.php#L12-L83)
- [ItemRequest.php:100-133](file://app/Models/ItemRequest.php#L100-L133)
- [ItemRequestLine.php:11-79](file://app/Models/ItemRequestLine.php#L11-L79)
- [ItemRequestLine.php:76-79](file://app/Models/ItemRequestLine.php#L76-L79)

#### PDF Creation: ItemRequestPdfController and Templates with Smart Logo Integration
Controller:
- Resolves the ItemRequest via route model binding
- Eager loads related division, lines, items, and base units
- Renders the shared document template through DomPDF
- Streams the PDF with an A4 paper size and a filename based on the request code

Templates:
- PDF wrapper template sets page size and body margins, then includes the shared document template in PDF mode
- **Shared document template with intelligent logo selection**: Implements conditional logic to choose between print-optimized (`rsv-core-system-mark-print.svg`) and screen-optimized (`rsv-core-system-mark-on-light.svg`) logos based on the `$mode` parameter
- Preview mode adds a toolbar and responsive zoom; PDF mode adjusts dimensions and removes shadows
- **All quantity displays use the new `formattedQuantity()` method for consistent localization**

**Updated** The PDF generation now consistently uses the `formattedQuantity()` method for all quantity displays and implements smart logo selection that automatically chooses the appropriate RSV Core System logo variant based on output mode.

```mermaid
sequenceDiagram
participant Client as "Client"
participant Route as "Signed PDF Route"
participant Controller as "ItemRequestPdfController"
participant View as "pdf.item-request"
participant Shared as "item-requests.document"
participant LogoLogic as "Logo Selection Logic"
Client->>Route : GET /permintaan-barang/{id}/pdf
Route->>Controller : Invoke controller
Controller->>View : Load view with ItemRequest
View->>Shared : Include shared document in PDF mode
Shared->>LogoLogic : Determine output mode (PDF vs preview)
LogoLogic-->>Shared : Return appropriate logo path
Shared-->>Client : Rendered PDF content with optimized logo and formatted quantities
```

**Diagram sources**
- [ItemRequestPdfController.php:11-18](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L18)
- [item-request.blade.php:17-19](file://resources/views/pdf/item-request.blade.php#L17-L19)
- [document.blade.php:4-7](file://resources/views/item-requests/document.blade.php#L4-L7)
- [document.blade.php:297](file://resources/views/item-requests/document.blade.php#L297)

**Section sources**
- [ItemRequestPdfController.php:9-18](file://app/Http/Controllers/ItemRequestPdfController.php#L9-L18)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)
- [document.blade.php:1-401](file://resources/views/item-requests/document.blade.php#L1-L401)

### Delivery Note System

#### DeliveryPdfController
The delivery note PDF controller provides authenticated access to professional shipping documents:

Key features:
- **Authentication Required**: Only authenticated users can access delivery notes
- **Status Validation**: Only shipped deliveries can generate PDFs (draft/cancelled return 404)
- **Eager Loading**: Optimizes database queries by loading warehouse, lines, items, shipper, and creator relationships
- **Professional Output**: Generates A4-formatted PDFs with company branding and structured layouts
- **File Naming**: Creates descriptive filenames like "Surat-Jalan-SJ-20261127-00001.pdf"

Implementation details:
- Uses Laravel's route model binding for automatic Delivery resolution
- Implements `abort_unless()` for status-based access control
- Leverages Barryvdh DomPDF facade for PDF generation
- Streams PDF directly to browser with appropriate headers

**Section sources**
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)

#### Delivery Model and Relationships
The Delivery model manages shipping records with comprehensive status tracking:

Core functionality:
- **Status Management**: Draft, Shipped, and Cancelled states with validation methods
- **Automatic Code Generation**: Creates sequential codes like "SJ-YYYYMMDD-NNNNN"
- **Date Handling**: Proper casting for delivery_date, shipped_at, and cancelled_at fields
- **Relationships**: Links to warehouses, items, users (creator/shipper/canceller), and inventory movements

Status methods:
- `isDraft()`: Checks if delivery is in draft state
- `isShipped()`: Validates delivery has been shipped (required for PDF generation)
- `isCancelled()`: Confirms delivery cancellation status

**Section sources**
- [Delivery.php:25-119](file://app/Models/Delivery.php#L25-L119)

#### DeliveryLine Model and Quantity Formatting
The DeliveryLine model represents individual items in shipments with enhanced quantity formatting:

Key features:
- **Decimal Precision**: Stores quantities with 3 decimal places precision
- **Formatted Display**: `formattedQuantity()` method provides localized number formatting
- **Relationships**: Links to parent delivery and associated items
- **Validation**: Ensures positive quantities through application logic

Quantity formatting:
- Uses Laravel's `Number::format()` helper for consistent localization
- Applies maximum precision of 3 decimal places
- Adapts to application locale settings
- Returns formatted strings suitable for display in PDFs and UI

**Section sources**
- [DeliveryLine.php:18-47](file://app/Models/DeliveryLine.php#L18-L47)

#### Professional Blade Templates with RSV Core System Branding
The delivery note system uses professional, A4-formatted Blade templates with integrated RSV Core System branding:

##### PDF Wrapper Template (`pdf.delivery-note.blade.php`)
- Sets up proper HTML structure for PDF generation
- Configures A4 page size with zero margins
- Includes the shared delivery document template
- Provides clean, minimal wrapper optimized for PDF rendering

##### Shared Document Template (`deliveries.document.blade.php`)
A comprehensive professional document template featuring:

**Company Branding:**
- **RSV Core System Logo Integration**: Professional logo placement using `public_path('images/brand/rsv-core-system-mark-print.svg')` for print-optimized output
- Company letterhead with "PT. RSV MANUFACTURE INDONESIA"
- Professional typography and spacing
- Consistent color scheme using Tailwind-inspired colors

**Document Structure:**
- Header section with title "Surat Jalan" and delivery number
- Information table showing delivery date, warehouse, recipient, and item count
- Professional item table with columns for number, code, name, specification, quantity, and unit
- Notes section for additional information
- Signature blocks for sender and receiver

**Styling Features:**
- Print-optimized CSS with proper page breaks
- Responsive table layouts with fixed column widths
- Alternating row colors for readability
- Professional borders and spacing
- Page-break-inside-avoid for table rows

**Data Display:**
- Formatted dates using Indonesian locale
- Dynamic item lists with padding for empty rows
- Conditional content display for optional fields
- **Uses `formattedQuantity()` method for consistent number presentation**

**Updated** The delivery note template now includes professional RSV Core System branding with the optimized print logo integrated into the header section.

**Section sources**
- [delivery-note.blade.php:1-21](file://resources/views/pdf/delivery-note.blade.php#L1-L21)
- [document.blade.php:1-332](file://resources/views/deliveries/document.blade.php#L1-L332)

#### Database Schema and Persistence
Both systems maintain separate but parallel database structures:

##### Item Requests Tables
- **ItemRequests table**: Primary key, unique code, requester name, nullable division reference, optional note, default pending status, timestamps, and index on status
- **ItemRequestLines table**: Foreign key to ItemRequests, foreign UUID to Items, decimal quantity, optional note, timestamps, and unique constraint on request+item pair

##### Delivery Tables
- **Deliveries table**: Primary key, auto-generated code, warehouse reference, recipient name, delivery date, status, note, user references, timestamps
- **DeliveryLines table**: Foreign key to Deliveries, foreign key to Items, decimal quantity, optional note, timestamps

These migrations establish the core relational structure for both request and delivery workflows.

**Section sources**
- [2026_11_19_000007_create_item_requests_table.php:14-27](file://database/migrations/2026_11_19_000007_create_item_requests_table.php#L14-L27)
- [2026_11_19_000008_create_item_request_lines_table.php:14-27](file://database/migrations/2026_11_19_000008_create_item_request_lines_table.php#L14-L27)

### Example Workflows

#### Creating an Item Request
Steps:
1. Open `/permintaan-barang`
2. Enter requester name and select an active division
3. Add one or more lines:
   - Search and select a master item, or type a manual item name
   - Enter a positive quantity
   - Optionally add per-line notes
4. Submit the form
5. On success, copy the ticket number, preview the document, download the PDF, or share via WhatsApp

Validation ensures:
- Required fields are filled
- Only active divisions and items are accepted
- Quantities are positive numbers
- No duplicate items exist within the same request

**Section sources**
- [ItemRequestForm.php:95-151](file://app/Livewire/ItemRequestForm.php#L95-L151)
- [ItemRequestForm.php:174-208](file://app/Livewire/ItemRequestForm.php#L174-L208)
- [item-request-form.blade.php:179-582](file://resources/views/livewire/item-request-form.blade.php#L179-L582)

#### Generating an Item Request PDF
Options:
- From the success view, click "Unduh PDF" to download the signed PDF
- Use the signed PDF URL generated by the component
- Access the signed route directly if you already have a valid token

Notes:
- The PDF route requires a signed URL
- The controller streams an A4 PDF named after the request code
- The shared document template renders both mapped and manual items
- **All quantities are displayed using the new `formattedQuantity()` method for consistent localization**
- **Smart logo selection automatically chooses the print-optimized RSV Core System logo for PDF output**

**Section sources**
- [ItemRequestForm.php:234-240](file://app/Livewire/ItemRequestForm.php#L234-L240)
- [ItemRequestPdfController.php:11-18](file://app/Http/Controllers/ItemRequestPdfController.php#L11-L18)
- [item-request.blade.php:17-19](file://resources/views/pdf/item-request.blade.php#L17-L19)
- [document.blade.php:4-7](file://resources/views/item-requests/document.blade.php#L4-L7)

#### Generating a Delivery Note PDF
Requirements:
- User must be authenticated
- Delivery must be in "shipped" status
- Delivery must exist in the database

Access methods:
- Via Filament admin panel: Navigate to Pengiriman → View delivery → Click "Cetak surat jalan"
- Direct URL: `/admin/pengiriman/{delivery}/surat-jalan` (requires authentication)

Process:
1. Authenticate as admin user
2. Navigate to delivered shipment
3. Verify delivery status is "shipped"
4. Click print button or access direct URL
5. Download professional A4-formatted delivery note PDF with integrated RSV Core System branding

**Section sources**
- [DeliveryPdfController.php:11-20](file://app/Http/Controllers/DeliveryPdfController.php#L11-20)
- [AdminPanelProvider.php:67-70](file://app/Providers/Filament/AdminPanelProvider.php#L67-L70)

#### Customizing Document Layouts
To customize printed documents:

##### Item Request Documents
- Edit the shared document template to adjust branding, section titles, table columns, spacing, and signature blocks
- **Modify the smart logo selection logic** in the PHP block at the top of the template to change logo paths or selection criteria
- Adjust PDF-specific styles in the PDF wrapper template
- Modify preview-only styles in the shared template for better screen presentation
- **When modifying quantity displays, use the `formattedQuantity()` method to maintain consistent formatting**

##### Delivery Note Documents
- Edit the shared delivery document template to adjust company branding, section titles, table layouts, and signature blocks
- **Update the RSV Core System logo path** from `public_path('images/brand/rsv-core-system-mark-print.svg')` to your preferred logo variant
- Modify the PDF wrapper template for specific PDF rendering requirements
- Update professional styling classes while maintaining A4 compatibility
- **Use the centralized `formattedQuantity()` method for all quantity displays**

Guidelines:
- Keep print styles separate from screen styles
- Ensure A4 page sizing and margins remain consistent
- Test long lists of lines to verify pagination behavior
- **Use the centralized quantity formatting method for all quantity displays**
- **Consider implementing similar smart logo selection logic for other document types**

**Section sources**
- [document.blade.php:1-401](file://resources/views/item-requests/document.blade.php#L1-L401)
- [document.blade.php:1-332](file://resources/views/deliveries/document.blade.php#L1-L332)
- [item-request.blade.php:1-21](file://resources/views/pdf/item-request.blade.php#L1-L21)

#### Live Preview Functionality
After submission:
- The success view includes a preview panel that renders the shared document in preview mode
- Users can print or save the preview using the browser's print dialog
- The preview scales responsively on smaller screens
- **Quantities are displayed using the new formatted method for consistency**
- **Screen-optimized RSV Core System logo is automatically selected for preview mode**

**Section sources**
- [item-request-form.blade.php:100-102](file://resources/views/livewire/item-request-form.blade.php#L100-L102)
- [item-request-preview.blade.php:1-4](file://resources/views/livewire/partials/item-request-preview.blade.php#L1-L4)
- [document.blade.php:4-7](file://resources/views/item-requests/document.blade.php#L4-L7)

#### Shareable Link Generation
- The component generates a temporary signed URL for the PDF
- The success view exposes a download button and a WhatsApp share button
- The share message includes the request code, requester name, division, and a call to action
- **Share messages use formatted quantities for consistent presentation across different locales**

Security:
- The PDF route uses Laravel's signed route middleware
- Unsigned access is forbidden

**Section sources**
- [ItemRequestForm.php:234-240](file://app/Livewire/ItemRequestForm.php#L234-L240)
- [ItemRequestForm.php:242-249](file://app/Livewire/ItemRequestForm.php#L242-L249)
- [web.php:15-17](file://routes/web.php#L15-L17)

#### Integration with the Approval Workflow
Approval data is modeled at both request and line levels:
- Request status constants include pending, processing, completed, partial, and rejected
- Line approval status constants include pending, approved, and rejected
- The models expose helper methods to check statuses and labels
- Tests assert that admin UI cannot manually change request status through the edit form, indicating controlled workflow transitions elsewhere

Integration points:
- Filament resources manage item requests and lines
- Line relation manager allows mapping manual items to master items
- Status changes should be handled by business logic or admin workflows outside this document

**Section sources**
- [ItemRequest.php:31-73](file://app/Models/ItemRequest.php#L31-L73)
- [ItemRequest.php:110-133](file://app/Models/ItemRequest.php#L110-L133)
- [ItemRequestLine.php:26-79](file://app/Models/ItemRequestLine.php#L26-L79)
- [ItemRequestFormTest.php:224-269](file://tests/Feature/ItemRequestFormTest.php#L224-L269)

## Dependency Analysis
High-level dependencies span both item request and delivery note systems with integrated branding assets:

### Item Request Dependencies
- Routes depend on Livewire component and controller classes
- Livewire component depends on models and services for data loading and persistence
- PDF controller depends on DomPDF facade and shared Blade templates
- Shared document template depends on ItemRequest and its relations
- **Smart logo selection depends on RSV Core System brand assets**
- **All quantity displays depend on the new `formattedQuantity()` method for consistent formatting**

### Delivery Note Dependencies
- Filament routes depend on DeliveryPdfController class
- Controller depends on Delivery model and relationships
- PDF generation relies on Barryvdh DomPDF package
- Templates depend on Delivery and DeliveryLine models
- **Professional branding depends on RSV Core System logo assets**
- **Quantity formatting uses centralized `formattedQuantity()` method**

```mermaid
graph LR
subgraph "Item Request System"
ItemRoutes["web.php"] --> ItemLivewire["ItemRequestForm.php"]
ItemRoutes --> ItemController["ItemRequestPdfController.php"]
ItemLivewire --> ItemModels["ItemRequest.php + ItemRequestLine.php"]
ItemLivewire --> ItemModel["Item.php"]
ItemController --> ItemPdfView["pdf.item-request.blade.php"]
ItemPdfView --> ItemSharedDoc["item-requests.document.blade.php"]
ItemSharedDoc --> LogoLogic["Smart Logo Selection"]
LogoLogic --> BrandAssets["RSV Core System Brand Assets"]
end
subgraph "Delivery Note System"
AdminRoutes["AdminPanelProvider.php"] --> DeliveryController["DeliveryPdfController.php"]
DeliveryController --> DeliveryModels["Delivery.php + DeliveryLine.php"]
DeliveryController --> DeliveryPdfView["pdf.delivery-note.blade.php"]
DeliveryPdfView --> DeliverySharedDoc["deliveries.document.blade.php"]
DeliverySharedDoc --> BrandAssets
end
ItemSharedDoc --> FormattedQty["formattedQuantity() methods"]
DeliverySharedDoc --> FormattedQty
```

**Diagram sources**
- [web.php:11-17](file://routes/web.php#L11-L17)
- [AdminPanelProvider.php:67-70](file://app/Providers/Filament/AdminPanelProvider.php#L67-L70)
- [ItemRequestForm.php:20-22](file://app/Livewire/ItemRequestForm.php#L20-L22)
- [DeliveryPdfController.php:9-21](file://app/Http/Controllers/DeliveryPdfController.php#L9-L21)
- [item-request.blade.php:17-19](file://resources/views/pdf/item-request.blade.php#L17-L19)
- [delivery-note.blade.php:17-18](file://resources/views/pdf/delivery-note.blade.php#L17-L18)
- [document.blade.php:4-7](file://resources/views/item-requests/document.blade.php#L4-L7)

**Section sources**
- [web.php:11-17](file://routes/web.php#L11-L17)
- [AdminPanelProvider.php:67-70](file://app/Providers/Filament/AdminPanelProvider.php#L67-L70)
- [ItemRequestForm.php:210-261](file://app/Livewire/ItemRequestForm.php#L210-L261)
- [DeliveryPdfController.php:11-20](file://app/Http/Controllers/DeliveryPdfController.php#L11-L20)

## Performance Considerations
Both systems implement performance optimizations with efficient branding integration:

### Item Request System
- Live search limits results to ten items and scopes to active items to reduce payload size
- Eager loading is used for related data in both the component render and PDF controller to avoid N+1 queries
- Validation runs before any database writes, preventing unnecessary transactions
- PDF rendering uses a shared template to minimize duplication and improve maintainability
- Pagination and printing styles are tuned for A4 pages to avoid excessive reflows
- **The centralized `formattedQuantity()` method reduces code duplication and improves performance by providing a single source of truth for quantity formatting**
- **Smart logo selection uses simple conditional logic to avoid complex computations**

### Delivery Note System
- Eager loading of warehouse, lines, items, shipper, and creator relationships prevents N+1 queries
- Status validation occurs early to avoid unnecessary database operations
- PDF generation uses optimized Blade templates with efficient CSS
- **Centralized quantity formatting eliminates redundant calculations**
- **Direct logo path resolution avoids unnecessary file system operations**

Recommendations:
- Cache frequently accessed lookup data such as active items and divisions if traffic increases
- Consider background jobs for large PDF generations if many concurrent requests occur
- Monitor query performance for search and list operations
- **Leverage the centralized quantity formatting method for consistent performance across all display contexts**
- **Consider caching logo paths if multiple document types require similar logo selection logic**

## Troubleshooting Guide
Common issues and resolutions for both systems:

### Item Request Issues
- Form does not submit:
  - Check required fields: requester name, division, and at least one line with quantity
  - Verify that the selected division and item are active
- Duplicate item error:
  - Ensure no two lines resolve to the same master item or manual name
- Manual item not saved:
  - If no master item matches, the manual name is stored in the line's manual name field
- PDF route returns forbidden:
  - Ensure the URL is signed and not expired
- PDF layout looks incorrect:
  - Inspect shared document template styles and PDF wrapper settings
  - **Verify that the correct logo variant is being selected for the output mode**
- Preview not visible:
  - Confirm the request was successfully submitted and the preview partial is included
- **Quantity formatting appears inconsistent:**
  - Ensure all quantity displays use the `formattedQuantity()` method
  - Check that locale settings are properly configured
  - Verify that the `Number::format()` helper is available in your environment
- **Logo display issues:**
  - Verify that the RSV Core System logo files exist in the expected locations
  - Check that the smart logo selection logic is correctly determining the output mode
  - Ensure proper file permissions for the brand assets directory

### Delivery Note Issues
- PDF returns 404 Not Found:
  - Verify delivery exists and is in "shipped" status
  - Check that user is authenticated
- PDF returns 403 Forbidden:
  - Ensure user has proper admin panel access
- Delivery note not displaying correctly:
  - Verify delivery has associated lines and items
  - Check that warehouse and item relationships are properly loaded
  - **Ensure the RSV Core System logo file is accessible at the specified path**
- **Quantity formatting issues:**
  - Confirm `formattedQuantity()` method is being called
  - Verify delivery line quantities are properly set
  - Check locale configuration for number formatting

Relevant test cases:
- Public form renders correctly
- Multiple items are saved and displayed
- Validation rejects inactive divisions, inactive items, non-positive quantities, and duplicates
- Manual item names are persisted and later mappable
- Signed PDF route returns PDF content and unsigned access is forbidden
- Standard requests fit on one A4 page; long requests span multiple pages
- **Quantity formatting is consistent across web and PDF outputs**
- **Smart logo selection works correctly for both PDF and preview modes**
- Authenticated users can download delivery note PDFs
- Draft deliveries return 404 for PDF generation
- Guest users are redirected to login for delivery PDF access
- Delivery documents contain expected content and formatting
- **RSV Core System branding is properly integrated in both document types**

**Section sources**
- [ItemRequestFormTest.php:22-271](file://tests/Feature/ItemRequestFormTest.php#L22-L271)
- [ItemRequestPdfTest.php:17-108](file://tests/Feature/ItemRequestPdfTest.php#L17-L108)
- [DeliveryPdfTest.php:22-76](file://tests/Feature/DeliveryPdfTest.php#L22-L76)

## Conclusion
The Document Generation module provides a comprehensive, robust solution for creating professional PDF documents across two distinct workflows: item requests and delivery notes, now enhanced with integrated RSV Core System branding. 

### Key Achievements

**Dual PDF Generation Systems:**
- **Item Request System**: Public-facing form with live preview, validation, and signed PDF generation
- **Delivery Note System**: Professional shipping documents with authentication and status-based access control

**Consistent Quality Standards:**
- **Professional Templates**: A4-formatted documents with proper branding, typography, and layout
- **Unified Quantity Formatting**: Centralized `formattedQuantity()` methods ensure consistent number presentation across all contexts
- **Localization Support**: Numbers adapt to application locale settings for international compatibility
- **RSV Core System Branding**: Intelligent logo selection that automatically chooses between print-optimized and screen-optimized variants based on output mode

**Security and Access Control:**
- **Signed URLs**: Secure sharing for public item requests
- **Authentication**: Protected access for delivery notes requiring admin privileges
- **Status Validation**: Business logic prevents inappropriate PDF generation

**Technical Excellence:**
- **Efficient Querying**: Eager loading and optimized database operations
- **Reusable Components**: Shared template patterns and centralized formatting logic
- **Comprehensive Testing**: Extensive test coverage for both systems
- **Maintainable Architecture**: Clear separation of concerns and modular design
- **Smart Branding Integration**: Automated logo selection logic that optimizes output quality for different use cases

The recent enhancement introducing consistent quantity formatting through centralized `formattedQuantity()` methods and intelligent RSV Core System logo selection ensures uniform presentation across all display contexts including web interfaces, PDFs, and share messages. The smart logo selection logic automatically chooses between print-optimized (`rsv-core-system-mark-print.svg`) and screen-optimized (`rsv-core-system-mark-on-light.svg`) variants based on the output mode, leveraging Laravel's localization capabilities to provide culturally appropriate number formatting while maintaining code consistency and performance.

Both systems demonstrate production-ready implementation with thorough testing, professional output quality, scalable architecture suitable for enterprise environments, and integrated branding that enhances visual identity across all generated documents.