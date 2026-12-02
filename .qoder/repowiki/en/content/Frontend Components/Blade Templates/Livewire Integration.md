# Livewire Integration

<cite>
**Referenced Files in This Document**
- [ItemRequestForm.php](file://app/Livewire/ItemRequestForm.php)
- [ProductionOutputForm.php](file://app/Livewire/ProductionOutputForm.php)
- [item-request-form.blade.php](file://resources/views/livewire/item-request-form.blade.php)
- [production-output-form.blade.php](file://resources/views/livewire/production-output-form.blade.php)
- [item-request-preview.blade.php](file://resources/views/livewire/partials/item-request-preview.blade.php)
- [document.blade.php](file://resources/views/item-requests/document.blade.php)
- [ProductionOutputService.php](file://app/Services/ProductionOutputService.php)
</cite>

## Update Summary
**Changes Made**
- Added comprehensive documentation for the new ProductionOutputForm Livewire component
- Updated architecture overview to include both item request and production output forms
- Enhanced detailed component analysis with production output form specifics
- Added material preview capabilities and real-time validation features
- Updated dependency analysis to include production output service integration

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
This document explains how Livewire components integrate with Blade templates in the RSV Helmet application. The system now includes two primary Livewire components: `ItemRequestForm` for item requests and `ProductionOutputForm` for production output recording. Both components provide real-time validation, item search capabilities, and live preview functionality without full page reloads.

The goal is to help you understand:
- How `item-request-form.blade.php` acts as the main Livewire component view for item requests.
- How `production-output-form.blade.php` provides comprehensive production output recording with material preview.
- How data binding works between Livewire properties and Blade inputs.
- How events are handled through Livewire actions.
- How real-time updates occur with debounced search and validation feedback.
- How to create new Livewire components and integrate them into existing views.

## Project Structure
The Livewire integration spans multiple components and services:

**Item Request Form:**
- Livewire component: `app/Livewire/ItemRequestForm.php`
- Main component view: `resources/views/livewire/item-request-form.blade.php`
- Preview partial: `resources/views/livewire/partials/item-request-preview.blade.php`
- Shared document template: `resources/views/item-requests/document.blade.php`

**Production Output Form:**
- Livewire component: `app/Livewire/ProductionOutputForm.php`
- Main component view: `resources/views/livewire/production-output-form.blade.php`
- Service layer: `app/Services/ProductionOutputService.php`

```mermaid
graph TB
subgraph "Item Request System"
ItemRequestForm["Livewire Component<br/>ItemRequestForm"] --> ItemRequestView["Blade View<br/>item-request-form.blade.php"]
ItemRequestView --> ItemPreview["Blade Partial<br/>item-request-preview.blade.php"]
ItemPreview --> DocumentTemplate["Blade Template<br/>document.blade.php"]
end
subgraph "Production Output System"
ProductionOutputForm["Livewire Component<br/>ProductionOutputForm"] --> ProductionOutputView["Blade View<br/>production-output-form.blade.php"]
ProductionOutputForm --> ProductionOutputService["Service Layer<br/>ProductionOutputService"]
ProductionOutputService --> InventoryMovement["Inventory Movement Model"]
ProductionOutputService --> ItemModel["Item Model"]
end
subgraph "Shared Services"
StockMovementService["StockMovementService"]
ProductionOutputService --> StockMovementService
end
```

**Diagram sources**
- [ItemRequestForm.php:20-22](file://app/Livewire/ItemRequestForm.php#L20-L22)
- [ProductionOutputForm.php:22-24](file://app/Livewire/ProductionOutputForm.php#L22-L24)
- [production-output-form.blade.php:1-441](file://resources/views/livewire/production-output-form.blade.php#L1-L441)
- [ProductionOutputService.php:15-19](file://app/Services/ProductionOutputService.php#L15-L19)

**Section sources**
- [ItemRequestForm.php:1-305](file://app/Livewire/ItemRequestForm.php#L1-L305)
- [ProductionOutputForm.php:1-459](file://app/Livewire/ProductionOutputForm.php#L1-L459)
- [production-output-form.blade.php:1-441](file://resources/views/livewire/production-output-form.blade.php#L1-L441)
- [ProductionOutputService.php:1-211](file://app/Services/ProductionOutputService.php#L1-L211)

## Core Components

### Item Request Form
- **Livewire Component**: `ItemRequestForm` holds public properties for form fields, line items, submission state, and helper values. It defines methods for adding/removing lines, selecting items, submitting the request, and resetting the form. It also prepares data for the Blade view, including divisions, active items, search results per line, and PDF/share links.
- **Main Blade View**: `item-request-form.blade.php` renders the complete form UI, binds inputs to Livewire properties, triggers actions via `wire:click`, and switches between form and success states based on component state.
- **Preview Partial**: `item-request-preview.blade.php` includes the shared document template in preview mode, wrapping it in a scrollable container.
- **Document Template**: `document.blade.php` renders a print-friendly document layout for an `ItemRequest` model instance, supporting both preview and PDF modes.

### Production Output Form
- **Livewire Component**: `ProductionOutputForm` manages production output recording with advanced features including real-time material preview, division-based item filtering, and comprehensive validation. It handles multiple line items with individual material consumption settings.
- **Main Blade View**: `production-output-form.blade.php` provides a rich interactive interface with live search dropdowns, quantity validation, material consumption toggles, and real-time material requirement previews.
- **Service Layer**: `ProductionOutputService` encapsulates business logic for inventory movements, material calculations, and production setting management.

Key responsibilities:
- **Data binding**: Two-way binding via `wire:model` and live debounced input via `wire:model.live.debounce`.
- **Event handling**: User actions call component methods using `wire:click`.
- **Real-time updates**: Validation feedback, search dropdowns, and state changes update the DOM without full reloads.
- **Material preview**: Live calculation of required materials based on production quantities and current stock levels.
- **Division scoping**: Items and settings are filtered by selected division for data isolation.

**Section sources**
- [ItemRequestForm.php:24-44](file://app/Livewire/ItemRequestForm.php#L24-L44)
- [ProductionOutputForm.php:26-49](file://app/Livewire/ProductionOutputForm.php#L26-L49)
- [item-request-form.blade.php:179-582](file://resources/views/livewire/item-request-form.blade.php#L179-L582)
- [production-output-form.blade.php:78-439](file://resources/views/livewire/production-output-form.blade.php#L78-L439)
- [ProductionOutputService.php:21-121](file://app/Services/ProductionOutputService.php#L21-L121)

## Architecture Overview
Both Livewire components follow a consistent architectural pattern with clear separation of concerns:

```mermaid
sequenceDiagram
participant User as "User"
participant FormView as "Blade View"
participant Component as "Livewire Component"
participant Service as "Service Layer"
participant DB as "Database"
Note over User,DB : Item Request Flow
User->>FormView : Fill item request form
FormView->>Component : wire : model bindings update properties
User->>FormView : Click "Tambah barang"
FormView->>Component : addLine()
Component-->>FormView : Updated lines array
User->>FormView : Type item query
FormView->>Component : selectItem(index, id)
Component-->>FormView : Selected item state updated
User->>FormView : Submit form
FormView->>Component : submit()
Component->>DB : Create ItemRequest and lines
DB-->>Component : Persisted record
Component-->>FormView : Set submitted=true, code, id
FormView->>FormView : Include preview with submitted request
Note over User,DB : Production Output Flow
User->>FormView : Select division
FormView->>Component : updatedDivisionId()
Component-->>FormView : Clear lines, refresh items
User->>FormView : Search for product
FormView->>Component : Debounced search
Component->>Service : searchItems(term)
Service-->>Component : Filtered items
Component-->>FormView : Search results
User->>FormView : Enter quantity
FormView->>Component : Real-time validation
Component->>Service : materialPreview(item, quantity)
Service-->>Component : Material requirements
Component-->>FormView : Live material preview
User->>FormView : Submit production output
FormView->>Component : submit()
Component->>Service : record(division, item, quantity)
Service->>DB : Create inventory movements
DB-->>Service : Persisted movements
Service-->>Component : Movement records
Component-->>FormView : Success state with recorded items
```

**Diagram sources**
- [item-request-form.blade.php:313-322](file://resources/views/livewire/item-request-form.blade.php#L313-L322)
- [production-output-form.blade.php:145-166](file://resources/views/livewire/production-output-form.blade.php#L145-L166)
- [production-output-form.blade.php:253-297](file://resources/views/livewire/production-output-form.blade.php#L253-L297)
- [ProductionOutputForm.php:63-71](file://app/Livewire/ProductionOutputForm.php#L63-L71)
- [ProductionOutputForm.php:95-106](file://app/Livewire/ProductionOutputForm.php#L95-L106)
- [ProductionOutputForm.php:117-179](file://app/Livewire/ProductionOutputForm.php#L117-L179)

## Detailed Component Analysis

### Livewire Component: ItemRequestForm
Responsibilities:
- Public properties bind to form fields and manage dynamic line items.
- Methods handle adding/removing lines, selecting items from catalog, clearing selections, and submitting the request.
- Validation rules and messages enforce required fields, valid divisions, unique items, and positive quantities.
- Rendering method prepares divisions, active items, per-line search results, and post-submission data (PDF URL, share message).

Key implementation patterns:
- Dynamic list management with unique keys for stable DOM reconciliation.
- Debounced live search bound to each line's query field.
- Transactional persistence for request header and lines.
- Locked property for submitted ID to prevent client-side tampering.

```mermaid
classDiagram
class ItemRequestForm {
+string requester_name
+string division_id
+string note
+array lines
+string website
+bool submitted
+string submittedCode
+int submittedId
+int nextLineKey
+mount() void
+addLine() void
+removeLine(index) void
+selectItem(index, itemId) void
+clearSelectedItem(index) void
+submit() void
+createAnother() void
+render() View
-resolveItemId(line) ?string
-findItemByName(name) ?Item
-searchItems(term) Collection
}
```

**Diagram sources**
- [ItemRequestForm.php:24-44](file://app/Livewire/ItemRequestForm.php#L24-L44)
- [ItemRequestForm.php:46-170](file://app/Livewire/ItemRequestForm.php#L46-L170)
- [ItemRequestForm.php:210-262](file://app/Livewire/ItemRequestForm.php#L210-L262)
- [ItemRequestForm.php:267-303](file://app/Livewire/ItemRequestForm.php#L267-L303)

### Livewire Component: ProductionOutputForm
Responsibilities:
- Manages production output recording with division-based item filtering and material consumption control.
- Provides real-time material preview showing required materials, current stock levels, and shortage calculations.
- Handles complex validation including production settings verification and material availability checks.
- Supports per-line material consumption toggling for flexible production workflows.

Key implementation patterns:
- Division-scoped item queries with composition filtering.
- Real-time material preview calculations using production settings.
- Per-line validation with custom error wrapping for granular feedback.
- Transactional inventory movement creation with rollback support.

```mermaid
classDiagram
class ProductionOutputForm {
+string recorder_name
+string division_id
+string occurred_at
+string note
+string website
+bool submitted
+string[] submittedMovementIds
+int nextLineKey
+lines[] lines
+mount() void
+updatedDivisionId() void
+addLine() void
+removeLine(index) void
+selectItem(index, itemId) void
+clearSelectedItem(index) void
+submit() void
+createAnother() void
+render() View
-recordableItems() Collection
-searchItems(term) Collection
-recordableItemRule() Closure
-divisionId() ?int
-divisionName() string
-composeNote() string
-missingSettingLabels(divisionId, consumeMaterials) array
-linePreview(item, quantity, consumeMaterials) array
-wrapLineErrors(index, exception) ValidationException
}
```

**Diagram sources**
- [ProductionOutputForm.php:26-49](file://app/Livewire/ProductionOutputForm.php#L26-L49)
- [ProductionOutputForm.php:53-195](file://app/Livewire/ProductionOutputForm.php#L53-L195)
- [ProductionOutputForm.php:238-285](file://app/Livewire/ProductionOutputForm.php#L238-L285)
- [ProductionOutputForm.php:290-458](file://app/Livewire/ProductionOutputForm.php#L290-L458)

### Main Blade Views
Both blade views implement similar patterns but with different feature sets:

**Item Request Form View:**
- Renders hero header, step indicators, and instructions
- Displays either success confirmation or main form based on `$submitted` state
- Binds inputs to Livewire properties using `wire:model` and `wire:model.live.debounce`
- Triggers component actions via `wire:click` for line management and submission

**Production Output Form View:**
- Provides comprehensive production output recording interface
- Implements live search dropdowns with debounced queries
- Shows real-time material requirements and stock availability
- Includes per-line material consumption toggles with instant feedback
- Displays validation errors inline with contextual guidance

**Section sources**
- [ItemRequestForm.php:24-44](file://app/Livewire/ItemRequestForm.php#L24-L44)
- [ProductionOutputForm.php:26-49](file://app/Livewire/ProductionOutputForm.php#L26-L49)
- [item-request-form.blade.php:34-102](file://resources/views/livewire/item-request-form.blade.php#L34-L102)
- [production-output-form.blade.php:14-76](file://resources/views/livewire/production-output-form.blade.php#L14-L76)

### Service Layer: ProductionOutputService
The service layer encapsulates complex business logic for production output processing:

Key responsibilities:
- **Item filtering**: Queries items with active compositions scoped to specific divisions
- **Production settings**: Manages effective settings inheritance from default to division-specific configurations
- **Material preview**: Calculates required materials, current stock levels, and shortage amounts
- **Inventory recording**: Creates production output movements with proper batch and warehouse assignments

Implementation highlights:
- Uses Eloquent relationships for efficient data loading
- Implements transactional operations for data consistency
- Provides comprehensive validation with meaningful error messages
- Supports both material consumption and simple output recording modes

**Section sources**
- [ProductionOutputService.php:15-121](file://app/Services/ProductionOutputService.php#L15-L121)
- [ProductionOutputService.php:123-211](file://app/Services/ProductionOutputService.php#L123-L211)

## Dependency Analysis
The Livewire components depend on models and services to prepare data and persist submissions:

**Item Request Form Dependencies:**
- Models: `Division`, `Item`, `ItemRequest`
- Database transactions for atomic writes
- URL generator for temporary signed PDF links
- Validation framework for custom rules and messages

**Production Output Form Dependencies:**
- Models: `Division`, `Item`, `InventoryMovement`, `ProductionBatch`, `ProductionSetting`, `Warehouse`
- Service: `ProductionOutputService` for business logic
- Service: `StockMovementService` for inventory operations
- Complex validation including production settings verification

```mermaid
graph LR
subgraph "Item Request Dependencies"
ItemRequestForm["ItemRequestForm"] --> DivisionModel["Division Model"]
ItemRequestForm --> ItemModel["Item Model"]
ItemRequestForm --> ItemRequestModel["ItemRequest Model"]
ItemRequestForm --> Validator["Validation Framework"]
ItemRequestForm --> DB["Database Transactions"]
ItemRequestForm --> URL["URL Generator"]
end
subgraph "Production Output Dependencies"
ProductionOutputForm["ProductionOutputForm"] --> DivisionModel
ProductionOutputForm --> ItemModel
ProductionOutputForm --> InventoryMovementModel["InventoryMovement Model"]
ProductionOutputForm --> ProductionOutputService["ProductionOutputService"]
ProductionOutputService --> StockMovementService["StockMovementService"]
ProductionOutputService --> ProductionSettingModel["ProductionSetting Model"]
ProductionOutputForm --> Validator
ProductionOutputForm --> DB
end
```

**Diagram sources**
- [ItemRequestForm.php:5-14](file://app/Livewire/ItemRequestForm.php#L5-L14)
- [ProductionOutputForm.php:5-16](file://app/Livewire/ProductionOutputForm.php#L5-L16)
- [ProductionOutputService.php:5-13](file://app/Services/ProductionOutputService.php#L5-L13)

**Section sources**
- [ItemRequestForm.php:5-14](file://app/Livewire/ItemRequestForm.php#L5-L14)
- [ProductionOutputForm.php:5-16](file://app/Livewire/ProductionOutputForm.php#L5-L16)
- [ProductionOutputService.php:5-13](file://app/Services/ProductionOutputService.php#L5-L13)

## Performance Considerations
Both components implement performance optimizations:

**Search Optimization:**
- Use `wire:model.live.debounce` for search inputs to reduce server round-trips while maintaining responsiveness
- Limit search results to a small set (e.g., top 10) to avoid heavy queries on every keystroke
- Scope searches to specific divisions to reduce result sets

**Data Loading:**
- Preload only necessary relationships (e.g., base unit of measure) in the component's render method
- Use eager loading for frequently accessed relationships like warehouses and batches
- Implement lazy loading for expensive operations like material preview calculations

**State Management:**
- Avoid unnecessary re-renders by keeping component state minimal and using locked properties for immutable values like IDs
- For large lists, consider pagination or virtualization strategies if the number of lines grows significantly
- Use computed properties for derived data that doesn't need to be stored in component state

**Transaction Handling:**
- Wrap database operations in transactions to ensure data consistency
- Implement proper error handling with rollback support for failed operations
- Use batch operations where possible to reduce database round-trips

## Troubleshooting Guide

**Common Issues and Resolutions:**

**Validation Errors Not Showing:**
- Ensure `@error('field')` directives match the exact property path, including array indices like `lines.$index.item_query`
- Check that validation rules are properly defined in the component's `rules()` method
- Verify that custom validation messages are correctly mapped to field paths

**Search Dropdown Not Updating:**
- Verify `wire:model.live.debounce.300ms` is applied to the correct line property
- Ensure the component's render method computes search results for non-empty queries
- Check that division scoping is properly implemented in search queries

**Material Preview Issues:**
- Confirm production settings are configured for the selected division
- Verify that items have active compositions defined
- Check that material warehouse is properly configured when material consumption is enabled

**Duplicate Items Allowed:**
- Confirm custom validator logic checks duplicates across selected and manual entries
- Add appropriate error messages for duplicate detection
- Ensure validation runs after all line items are processed

**Submitted State Not Persisting:**
- Ensure `$submittedId` is marked as locked and that the success view includes the preview partial only when `$submittedRequest`, `$pdfUrl`, and `$shareMessage` are present
- Check that transaction commits successfully before setting submitted state

**Production Settings Validation:**
- Verify that missing production settings are properly detected and reported
- Ensure error messages guide users to complete production configuration
- Check that per-line validation provides specific feedback about which settings are missing

**Section sources**
- [ItemRequestForm.php:95-152](file://app/Livewire/ItemRequestForm.php#L95-L152)
- [ProductionOutputForm.php:117-179](file://app/Livewire/ProductionOutputForm.php#L117-L179)
- [ProductionOutputForm.php:386-405](file://app/Livewire/ProductionOutputForm.php#L386-L405)
- [item-request-form.blade.php:468-473](file://resources/views/livewire/item-request-form.blade.php#L468-L473)

## Conclusion
The Livewire integration demonstrates a robust pattern for building interactive forms with real-time validation and preview capabilities:

**Item Request Form:**
- `ItemRequestForm` encapsulates form logic, validation, and persistence
- `item-request-form.blade.php` provides a rich interactive UI with real-time updates
- `item-request-preview.blade.php` reuses a shared document template for consistent preview and PDF rendering

**Production Output Form:**
- `ProductionOutputForm` provides comprehensive production output recording with advanced material preview
- `production-output-form.blade.php` implements sophisticated user interactions with live search and validation
- `ProductionOutputService` handles complex business logic for inventory management and material calculations

Both components follow Livewire best practices, enabling seamless user experiences without full page reloads. The architecture supports extensibility through service layers and maintains clean separation between presentation and business logic.

To extend this pattern:
- Create new Livewire components with public properties and methods
- Build corresponding Blade views with `wire:model` bindings and `wire:click` actions
- Use service layers for complex business logic
- Implement partials to reuse common UI elements like previews or tables
- Keep component state minimal and leverage locked properties for security-sensitive values
- Use debounced live binding for search inputs to balance responsiveness with performance

[No sources needed since this section summarizes without analyzing specific files]