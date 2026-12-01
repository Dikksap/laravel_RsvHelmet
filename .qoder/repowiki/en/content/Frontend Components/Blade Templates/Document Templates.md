# Document Templates

<cite>
**Referenced Files in This Document**
- [document.blade.php](file://resources/views/deliveries/document.blade.php)
- [delivery-note.blade.php](file://resources/views/pdf/delivery-note.blade.php)
- [DeliveryPdfController.php](file://app/Http/Controllers/DeliveryPdfController.php)
- [AdminPanelProvider.php](file://app/Providers/Filament/AdminPanelProvider.php)
- [DeliveryPdfTest.php](file://tests/Feature/DeliveryPdfTest.php)
</cite>

## Update Summary
**Changes Made**
- Complete redesign of delivery document template with modern CSS styling
- Implementation of flexbox-based layouts for better responsiveness
- Improved print formatting with optimized page breaks and spacing
- Enhanced visual design with consistent typography and color scheme
- Updated PDF generation workflow with proper relationship loading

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
This document explains the delivery note document templates used for both web display and PDF generation. It covers:
- The redesigned shared document template structure for rendering delivery notes as printable pages.
- The PDF wrapper template that prepares the environment for PDF rendering.
- Modern CSS styling differences between web preview/print and PDF output.
- Data formatting rules for print-friendly output with improved layout optimization.
- Integration with the PDF generation service via the controller and routes.
- Practical guidance for creating new document templates and customizing existing ones.

## Project Structure
The delivery document system is composed of:
- A redesigned Blade view for the document layout with modern CSS styling and flexbox layouts.
- A PDF-specific Blade view that includes the shared document with PDF mode configuration.
- A controller that loads the PDF view, configures paper size, and streams the generated PDF.
- Routes that expose authenticated endpoints for downloading the PDF.
- Comprehensive test coverage ensuring proper functionality and print behavior.

```mermaid
graph TB
WebRoute["Authenticated Route<br/>/pengiriman/{delivery}/surat-jalan"] --> Controller["DeliveryPdfController"]
Controller --> PdfFacade["Barryvdh DomPDF Facade"]
PdfFacade --> PdfView["pdf.delivery-note"]
PdfView --> SharedDoc["deliveries.document (modern CSS)"]
Tests["DeliveryPdfTest"] --> Validation["Print & Layout Validation"]
```

**Diagram sources**
- [AdminPanelProvider.php:70-71](file://app/Providers/Filament/AdminPanelProvider.php#L70-L71)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [delivery-note.blade.php:18](file://resources/views/pdf/delivery-note.blade.php#L18)
- [DeliveryPdfTest.php:22-33](file://tests/Feature/DeliveryPdfTest.php#L22-L33)

**Section sources**
- [AdminPanelProvider.php:70-71](file://app/Providers/Filament/AdminPanelProvider.php#L70-L71)
- [DeliveryPdfController.php:1-22](file://app/Http/Controllers/DeliveryPdfController.php#L1-L22)
- [delivery-note.blade.php:1-21](file://resources/views/pdf/delivery-note.blade.php#L1-L21)
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)
- [DeliveryPdfTest.php:1-199](file://tests/Feature/DeliveryPdfTest.php#L1-L199)

## Core Components
- Redesigned shared document template: defines the visual structure with modern CSS, flexbox layouts, and optimized print styles.
- PDF wrapper template: sets up the HTML head, page size, and includes the shared document in PDF mode.
- PDF controller: validates delivery status, eager-loads relationships, renders the PDF view, and streams the file.
- Routes: define authenticated endpoints for PDF download within the Filament admin panel.
- Test suite: comprehensive validation of PDF generation, print behavior, and layout optimization.

Key responsibilities:
- Rendering data consistently across web and PDF outputs with modern styling.
- Ensuring print-friendly layouts using optimized table structures and explicit page settings.
- Securing PDF access through authenticated routes.
- Providing responsive design patterns for different screen sizes.

**Section sources**
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)
- [delivery-note.blade.php:1-21](file://resources/views/pdf/delivery-note.blade.php#L1-L21)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [AdminPanelProvider.php:70-71](file://app/Providers/Filament/AdminPanelProvider.php#L70-L71)
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)

## Architecture Overview
The end-to-end flow for generating a delivery note PDF:

```mermaid
sequenceDiagram
participant User as "Authenticated User"
participant Router as "Filament Routes"
participant Controller as "DeliveryPdfController"
participant Model as "Delivery Model"
participant PDF as "DomPDF Facade"
participant View as "pdf.delivery-note"
participant Doc as "deliveries.document"
User->>Router : GET /pengiriman/{id}/surat-jalan
Router->>Controller : Invoke controller
Controller->>Model : Validate shipped status
Controller->>Model : Eager-load warehouse, lines.item.baseUom, shipper, creator
Controller->>PDF : loadView('pdf.delivery-note')
PDF->>View : Render PDF view
View->>Doc : Include shared document with modern CSS
Doc-->>PDF : Rendered HTML/CSS
PDF-->>User : Stream PDF file
```

**Diagram sources**
- [AdminPanelProvider.php:70-71](file://app/Providers/Filament/AdminPanelProvider.php#L70-L71)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [delivery-note.blade.php:18](file://resources/views/pdf/delivery-note.blade.php#L18)
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)

## Detailed Component Analysis

### Redesigned Shared Document Template: resources/views/deliveries/document.blade.php
Purpose:
- Renders the complete delivery note document with modern CSS styling for both web preview and PDF output.
- Uses a single source of truth for layout, content, and enhanced styling.

Structure:
- Preprocessing: sorts delivery lines by ID and optimizes data presentation.
- Modern CSS Styling:
  - Base typography with Arial/Helvetica sans-serif fonts.
  - Box-sizing normalization for consistent layout.
  - Paper container sized to A4 dimensions with optimized margins.
  - Header section with company branding and document title/code.
  - Metadata section with two-column layout using inline-block elements.
  - Items table with float-based columns for code, name, specification, quantity, and unit.
  - Signature block for sender and receiver with proper spacing.
  - Print-optimized styles with page-break-inside properties.

Data binding:
- Expects a `delivery` object with:
  - `code`, `delivery_date`, `warehouse`, `recipient_name`, `note`.
  - `lines` collection where each line has:
    - `item` (nullable), `quantity`, `note`.
    - `item.baseUom.code` for unit code.
    - `formattedQuantity()` method for formatted quantity display.

Styling highlights:
- Float-based column layouts for predictable pagination.
- Consistent spacing with millimeter units for print accuracy.
- Color scheme using Tailwind-inspired grays (#111827, #6b7280).
- Page-break optimization with `page-break-inside: avoid`.
- Responsive design patterns for different screen sizes.

Print behavior:
- Optimized for A4 paper with precise millimeter measurements.
- Proper page breaks to prevent content splitting.
- Clean typography optimized for printing.

```mermaid
flowchart TD
Start(["Render document.blade.php"]) --> Prepare["Sort delivery lines by ID"]
Prepare --> Header["Render header with company branding"]
Header --> Meta["Render metadata with two-column layout"]
Meta --> Items["Render items table with float columns"]
Items --> Notes["Render optional notes section"]
Notes --> Signatures["Render signature block"]
Signatures --> End(["Document ready for web or PDF"])
```

**Diagram sources**
- [document.blade.php:1-3](file://resources/views/deliveries/document.blade.php#L1-L3)
- [document.blade.php:236-319](file://resources/views/deliveries/document.blade.php#L236-L319)

**Section sources**
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)

### PDF Wrapper Template: resources/views/pdf/delivery-note.blade.php
Purpose:
- Provides minimal HTML shell for PDF rendering.
- Sets page size to A4 and zero body margin.
- Includes the shared document with modern CSS styling.

Behavior:
- Title uses the delivery code.
- Delegates all layout and styling to the redesigned shared document.

**Section sources**
- [delivery-note.blade.php:1-21](file://resources/views/pdf/delivery-note.blade.php#L1-L21)

### PDF Controller: app/Http/Controllers/DeliveryPdfController.php
Responsibilities:
- Validates delivery status using `isShipped()` method before processing.
- Resolves the `Delivery` model via route binding.
- Eager-loads related data to avoid N+1 queries: `warehouse`, `lines.item.baseUom`, `shipper`, `creator`.
- Renders the PDF view using the DomPDF facade.
- Configures paper size to A4.
- Streams the PDF with a filename based on the delivery code.

Error handling:
- Returns 404 if delivery is not shipped using `abort_unless`.
- Access is protected by authentication middleware; unauthenticated requests are redirected.

**Section sources**
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)

### Routes: app/Providers/Filament/AdminPanelProvider.php
Endpoints:
- `/pengiriman/{delivery}/surat-jalan`: Authenticated route to download the delivery note PDF.

Security:
- Route is defined within authenticated routes scope.
- Requires user authentication to access PDF downloads.

**Section sources**
- [AdminPanelProvider.php:70-71](file://app/Providers/Filament/AdminPanelProvider.php#L70-L71)

### Test Coverage: tests/Feature/DeliveryPdfTest.php
Comprehensive testing ensures:
- Authenticated users can download delivery note PDFs.
- Draft deliveries return 404 errors.
- Guest users are redirected to login.
- Document renders correct delivery information.
- Signature names remain blank in PDF output.
- Notes can be added and modified from delivery page.
- Standard delivery notes fit on one A4 page.
- Long delivery notes flow onto additional pages.
- Print action visibility is controlled by delivery status.

**Section sources**
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)

## Dependency Analysis
Relationships among components:

```mermaid
graph LR
AuthUser["Authenticated User"] --> Route["Route /pengiriman/{id}/surat-jalan"]
Route --> Controller["DeliveryPdfController"]
Controller --> Model["Delivery (+warehouse, lines.item.baseUom, shipper, creator)"]
Controller --> View["pdf.delivery-note"]
View --> Shared["deliveries.document"]
Shared --> Tests["DeliveryPdfTest"]
```

Coupling and cohesion:
- The redesigned shared document template centralizes presentation logic with modern CSS.
- The PDF wrapper isolates PDF-specific concerns while reusing the shared template.
- The controller depends on the DomPDF facade and model relationships but remains thin.
- Comprehensive test coverage ensures reliability and maintainability.

External dependencies:
- Barryvdh DomPDF facade for PDF generation.
- Laravel routing and authentication middleware.
- Filament admin panel integration.

Potential circular dependencies:
- None observed; views are included by controllers/routes, not vice versa.

**Diagram sources**
- [AdminPanelProvider.php:70-71](file://app/Providers/Filament/AdminPanelProvider.php#L70-L71)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [delivery-note.blade.php:18](file://resources/views/pdf/delivery-note.blade.php#L18)
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)

**Section sources**
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [AdminPanelProvider.php:70-71](file://app/Providers/Filament/AdminPanelProvider.php#L70-L71)
- [delivery-note.blade.php:18](file://resources/views/pdf/delivery-note.blade.php#L18)
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)

## Performance Considerations
- Eager loading: The controller preloads `warehouse`, `lines.item.baseUom`, `shipper`, `creator` to minimize database queries during PDF rendering.
- Optimized table layout: Float-based columns and explicit widths reduce layout recalculations in the PDF engine.
- Minimal DOM: The PDF wrapper keeps the HTML shell minimal to reduce parsing overhead.
- Print optimization: CSS properties like `page-break-inside: avoid` prevent content splitting across pages.
- Modern CSS: Box-sizing normalization and consistent spacing improve rendering performance.

Recommendations:
- Keep additional sections or images lightweight.
- Avoid heavy CSS animations or JavaScript in templates.
- Use conditional rendering to skip unnecessary blank rows when possible.
- Leverage the existing modern CSS patterns for consistency.

## Troubleshooting Guide
Common issues and resolutions:

- Unauthenticated PDF URL returns redirect to login:
  - Ensure the user is authenticated before accessing the PDF endpoint.
  - Verify the route is accessed within the Filament admin panel context.

- Delivery note returns 404 error:
  - Confirm the delivery status is "shipped" using the `isShipped()` method.
  - Check that the delivery exists and is accessible to the current user.

- Missing relationships in PDF:
  - Confirm the controller eager-loads `warehouse`, `lines.item.baseUom`, `shipper`, `creator`.
  - Check that the model relationships exist and return expected data.

- Layout issues in PDF:
  - Validate that the shared document's modern CSS classes are applied correctly.
  - Inspect CSS overrides for float-based columns and ensure they are present.
  - Check page-break properties for proper content flow.

- Print quality issues:
  - Verify that millimeter-based spacing is used consistently.
  - Ensure `page-break-inside: avoid` is applied to important sections.
  - Check that font sizes and colors are optimized for print.

Validation references:
- Feature tests assert that authenticated users can download PDFs and draft deliveries return 404.
- Tests verify proper page count for standard and long delivery notes.

**Section sources**
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [document.blade.php:121-205](file://resources/views/deliveries/document.blade.php#L121-L205)

## Conclusion
The delivery document system features a complete redesign with modern CSS styling and improved print formatting. The shared Blade template provides consistent presentation across web and PDF outputs with enhanced visual design. The PDF wrapper template delegates layout to the redesigned shared document while configuring the PDF environment. The controller integrates with DomPDF to stream secure, authenticated PDF downloads. With comprehensive test coverage and optimized performance characteristics, the system provides reliable delivery note generation following established patterns—eager-loading relationships, using optimized table layouts, and applying print-specific style optimizations—you can create new document templates and customize existing ones effectively.