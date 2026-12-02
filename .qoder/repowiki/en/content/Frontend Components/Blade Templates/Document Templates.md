# Document Templates

<cite>
**Referenced Files in This Document**
- [document.blade.php](file://resources/views/deliveries/document.blade.php)
- [delivery-note.blade.php](file://resources/views/pdf/delivery-note.blade.php)
- [production-output-report.blade.php](file://resources/views/pdf/production-output-report.blade.php)
- [DeliveryPdfController.php](file://app/Http/Controllers/DeliveryPdfController.php)
- [ProductionOutputReportPdfController.php](file://app/Http/Controllers/ProductionOutputReportPdfController.php)
- [AdminPanelProvider.php](file://app/Providers/Filament/AdminPanelProvider.php)
- [DeliveryPdfTest.php](file://tests/Feature/DeliveryPdfTest.php)
- [ProductionOutputReportTest.php](file://tests/Feature/ProductionOutputReportTest.php)
</cite>

## Update Summary
**Changes Made**
- Added comprehensive documentation for the new production output report PDF template with professional formatting
- Updated architecture overview to include both delivery notes and production output reports
- Enhanced section on PDF template patterns and styling approaches
- Added detailed analysis of the production output report template structure and data presentation
- Expanded troubleshooting guide to cover production report specific issues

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
This document explains the document templates used for both web display and PDF generation, covering delivery notes and production output reports. It covers:
- The redesigned shared document template structure for rendering delivery notes as printable pages.
- The new production output report PDF template with professional formatting and data presentation.
- Modern CSS styling differences between web preview/print and PDF output.
- Data formatting rules for print-friendly output with improved layout optimization.
- Integration with the PDF generation service via controllers and routes.
- Practical guidance for creating new document templates and customizing existing ones.

## Project Structure
The document system is composed of:
- A redesigned Blade view for delivery documents with modern CSS styling and flexbox layouts.
- A PDF-specific Blade view that includes the shared document with PDF mode configuration.
- A comprehensive production output report PDF template with professional formatting and landscape orientation.
- Controllers that load PDF views, configure paper sizes, and stream generated files.
- Routes that expose authenticated endpoints for downloading PDFs.
- Comprehensive test coverage ensuring proper functionality and print behavior.

```mermaid
graph TB
WebRoute["Authenticated Route<br/>/pengiriman/{delivery}/surat-jalan"] --> DeliveryController["DeliveryPdfController"]
ReportRoute["Authenticated Route<br/>/laporan/hasil-produksi"] --> ReportController["ProductionOutputReportPdfController"]
DeliveryController --> PdfFacade["Barryvdh DomPDF Facade"]
ReportController --> PdfFacade
PdfFacade --> DeliveryPdfView["pdf.delivery-note"]
PdfFacade --> ReportPdfView["pdf.production-output-report"]
DeliveryPdfView --> SharedDoc["deliveries.document (modern CSS)"]
ReportPdfView --> ProfessionalLayout["Professional Layout & Styling"]
Tests["DeliveryPdfTest + ProductionOutputReportTest"] --> Validation["Print & Layout Validation"]
```

**Diagram sources**
- [AdminPanelProvider.php:70-79](file://app/Providers/Filament/AdminPanelProvider.php#L70-L79)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)
- [delivery-note.blade.php:18](file://resources/views/pdf/delivery-note.blade.php#L18)
- [production-output-report.blade.php:25](file://resources/views/pdf/production-output-report.blade.php#L25)

**Section sources**
- [AdminPanelProvider.php:70-79](file://app/Providers/Filament/AdminPanelProvider.php#L70-L79)
- [DeliveryPdfController.php:1-22](file://app/Http/Controllers/DeliveryPdfController.php#L1-L22)
- [ProductionOutputReportPdfController.php:1-30](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L1-L30)
- [delivery-note.blade.php:1-21](file://resources/views/pdf/delivery-note.blade.php#L1-L21)
- [production-output-report.blade.php:1-385](file://resources/views/pdf/production-output-report.blade.php#L1-L385)
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)
- [DeliveryPdfTest.php:1-199](file://tests/Feature/DeliveryPdfTest.php#L1-L199)
- [ProductionOutputReportTest.php:1-388](file://tests/Feature/ProductionOutputReportTest.php#L1-L388)

## Core Components
- Redesigned shared document template: defines the visual structure with modern CSS, flexbox layouts, and optimized print styles.
- PDF wrapper template: sets up the HTML head, page size, and includes the shared document in PDF mode.
- Production output report PDF template: comprehensive professional report with landscape orientation, multiple data sections, and advanced styling.
- PDF controllers: validate data, eager-load relationships, render PDF views, and stream files with appropriate configurations.
- Routes: define authenticated endpoints for PDF downloads within the Filament admin panel.
- Test suites: comprehensive validation of PDF generation, print behavior, and layout optimization for both delivery notes and production reports.

Key responsibilities:
- Rendering data consistently across web and PDF outputs with modern styling.
- Ensuring print-friendly layouts using optimized table structures and explicit page settings.
- Securing PDF access through authenticated routes.
- Providing responsive design patterns for different screen sizes.
- Supporting complex data presentations with multiple summary sections and detailed records.

**Section sources**
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)
- [delivery-note.blade.php:1-21](file://resources/views/pdf/delivery-note.blade.php#L1-L21)
- [production-output-report.blade.php:1-385](file://resources/views/pdf/production-output-report.blade.php#L1-L385)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)
- [AdminPanelProvider.php:70-79](file://app/Providers/Filament/AdminPanelProvider.php#L70-L79)
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)
- [ProductionOutputReportTest.php:32-49](file://tests/Feature/ProductionOutputReportTest.php#L32-L49)

## Architecture Overview
The end-to-end flow for generating both delivery note and production output report PDFs:

```mermaid
sequenceDiagram
participant User as "Authenticated User"
participant Router as "Filament Routes"
participant DeliveryCtrl as "DeliveryPdfController"
participant ReportCtrl as "ProductionOutputReportPdfController"
participant Model as "Delivery/Report Models"
participant PDF as "DomPDF Facade"
participant View as "PDF Views"
User->>Router : GET /pengiriman/{id}/surat-jalan
Router->>DeliveryCtrl : Invoke delivery controller
DeliveryCtrl->>Model : Validate shipped status
DeliveryCtrl->>PDF : loadView('pdf.delivery-note')
PDF->>View : Render delivery PDF
User->>Router : GET /laporan/hasil-produksi
Router->>ReportCtrl : Invoke report controller
ReportCtrl->>Model : Build report data
ReportCtrl->>PDF : loadView('pdf.production-output-report')
PDF->>View : Render production report PDF
View-->>User : Stream PDF file
```

**Diagram sources**
- [AdminPanelProvider.php:70-79](file://app/Providers/Filament/AdminPanelProvider.php#L70-L79)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)
- [delivery-note.blade.php:18](file://resources/views/pdf/delivery-note.blade.php#L18)
- [production-output-report.blade.php:25](file://resources/views/pdf/production-output-report.blade.php#L25)

## Detailed Component Analysis

### Production Output Report PDF Template: resources/views/pdf/production-output-report.blade.php
**New** - Professional report template with comprehensive data presentation

Purpose:
- Renders a complete production output report with professional formatting for landscape-oriented PDF output.
- Presents multiple data sections including division summaries, item totals, and detailed movement records.
- Uses advanced CSS styling with precise millimeter measurements for optimal print quality.

Structure:
- Preprocessing: formats quantities using Laravel's Number helper with locale-aware formatting.
- Professional Layout:
  - Landscape A4 orientation with optimized margins (12mm top/bottom, 16mm left/right).
  - Company branding with logo integration and professional typography.
  - Header section with company information, report title, and period display.
  - Metadata section with filter information including division, batch, warehouse, and search criteria.
  - Multiple data sections:
    - Division recap table with movement counts and total quantities.
    - Grand total per item table with item codes, names, units, and aggregated quantities.
    - Detailed production movements table with timestamps, divisions, batches, and warehouse information.
  - Footer section with generation timestamp, user information, and record count.

Data binding:
- Expects a `report` array with:
  - `filters`: associative array containing division, batch, warehouse, and search filters.
  - `movement_count`: total number of production movements.
  - `divisions`: collection of division summaries with name, movement count, and quantity.
  - `items`: collection of item summaries with code, name, unit, movement count, and quantity.
  - `movements`: collection of detailed inventory movements with full relationship data.
  - `total_quantity`: sum of all production quantities.
  - `generated_at`: timestamp when report was generated.
  - `generated_by`: optional user who generated the report.

Styling highlights:
- Professional color scheme using Tailwind-inspired grays (#111827, #6b7280, #4b5563).
- Precise millimeter-based spacing for consistent print output.
- Advanced table layouts with fixed widths and optimized column proportions.
- Page-break optimization with `page-break-inside: avoid` for table rows.
- Responsive typography with pt-based font sizes for print accuracy.
- Number formatting with locale-aware decimal separators and precision control.

Print behavior:
- Optimized for landscape A4 paper with precise millimeter measurements.
- Proper page breaks to prevent content splitting across pages.
- Clean typography optimized for professional printing.
- Consistent spacing and alignment throughout all sections.

```mermaid
flowchart TD
Start(["Render production-output-report.blade.php"]) --> Format["Format quantities with Number helper"]
Format --> Header["Render professional header with branding"]
Header --> Meta["Render metadata with filter information"]
Meta --> CheckEmpty{"Any movements?"}
CheckEmpty --> |No| EmptyState["Display empty state message"]
CheckEmpty --> |Yes| DivisionSummary["Render division recap table"]
DivisionSummary --> ItemSummary["Render grand total per item table"]
ItemSummary --> DetailTable["Render detailed movements table"]
DetailTable --> Footer["Render footer with generation info"]
EmptyState --> Footer
Footer --> End(["Document ready for PDF output"])
```

**Diagram sources**
- [production-output-report.blade.php:4-9](file://resources/views/pdf/production-output-report.blade.php#L4-L9)
- [production-output-report.blade.php:233-380](file://resources/views/pdf/production-output-report.blade.php#L233-L380)

**Section sources**
- [production-output-report.blade.php:1-385](file://resources/views/pdf/production-output-report.blade.php#L1-L385)

### Production Output Report Controller: app/Http/Controllers/ProductionOutputReportPdfController.php
**New** - Controller for generating production output reports

Responsibilities:
- Accepts request parameters for filtering production data by division, batch, warehouse, date range, and search terms.
- Delegates data building to the `ProductionOutputReportService` for efficient query processing.
- Adds user information to the report context for audit trail purposes.
- Renders the production output report PDF view using the DomPDF facade.
- Configures landscape paper orientation for optimal data presentation.
- Streams the PDF with a filename based on the current timestamp.

Error handling:
- Access is protected by authentication middleware; unauthenticated requests are redirected.
- Service layer handles data validation and error conditions.

**Section sources**
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)

### Routes: app/Providers/Filament/AdminPanelProvider.php
Endpoints:
- `/pengiriman/{delivery}/surat-jalan`: Authenticated route to download the delivery note PDF.
- `/laporan/hasil-produksi`: Authenticated route to download the production output report PDF.

Security:
- Both routes are defined within authenticated routes scope.
- Require user authentication to access PDF downloads.

**Section sources**
- [AdminPanelProvider.php:70-79](file://app/Providers/Filament/AdminPanelProvider.php#L70-L79)

### Test Coverage: tests/Feature/ProductionOutputReportTest.php
**New** - Comprehensive testing for production output reports

Comprehensive testing ensures:
- Authenticated users can download production output report PDFs.
- Guest users are redirected to login.
- Reports correctly filter by division, batch, warehouse, and search terms.
- Division summaries are accurately calculated and presented.
- Grand totals per item are properly aggregated.
- Detailed movement records are included with full relationship data.
- Empty states are handled gracefully when no data matches filters.
- Report URLs carry active filters for consistent user experience.
- Excel export functionality works alongside PDF generation.

**Section sources**
- [ProductionOutputReportTest.php:32-49](file://tests/Feature/ProductionOutputReportTest.php#L32-L49)
- [ProductionOutputReportTest.php:51-152](file://tests/Feature/ProductionOutputReportTest.php#L51-L152)
- [ProductionOutputReportTest.php:154-237](file://tests/Feature/ProductionOutputReportTest.php#L154-L237)
- [ProductionOutputReportTest.php:239-324](file://tests/Feature/ProductionOutputReportTest.php#L239-L324)

## Dependency Analysis
Relationships among components:

```mermaid
graph LR
AuthUser["Authenticated User"] --> Route["Routes /pengiriman/{id}/surat-jalan & /laporan/hasil-produksi"]
Route --> DeliveryController["DeliveryPdfController"]
Route --> ReportController["ProductionOutputReportPdfController"]
DeliveryController --> DeliveryModel["Delivery (+warehouse, lines.item.baseUom, shipper, creator)"]
ReportController --> ReportService["ProductionOutputReportService"]
ReportService --> ReportModel["InventoryMovement (+item, productionBatch, warehouse)"]
DeliveryController --> DeliveryView["pdf.delivery-note"]
ReportController --> ReportView["pdf.production-output-report"]
DeliveryView --> Shared["deliveries.document"]
Shared --> Tests["DeliveryPdfTest"]
ReportView --> ReportTests["ProductionOutputReportTest"]
```

Coupling and cohesion:
- The redesigned shared document template centralizes presentation logic with modern CSS.
- The production output report template provides comprehensive professional formatting with multiple data sections.
- Controllers remain thin, delegating business logic to services where appropriate.
- Comprehensive test coverage ensures reliability and maintainability for both delivery notes and production reports.

External dependencies:
- Barryvdh DomPDF facade for PDF generation.
- Laravel routing and authentication middleware.
- Filament admin panel integration.
- Laravel Number helper for locale-aware number formatting.

Potential circular dependencies:
- None observed; views are included by controllers/routes, not vice versa.

**Diagram sources**
- [AdminPanelProvider.php:70-79](file://app/Providers/Filament/AdminPanelProvider.php#L70-L79)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)
- [delivery-note.blade.php:18](file://resources/views/pdf/delivery-note.blade.php#L18)
- [production-output-report.blade.php:25](file://resources/views/pdf/production-output-report.blade.php#L25)
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)
- [ProductionOutputReportTest.php:32-49](file://tests/Feature/ProductionOutputReportTest.php#L32-L49)

**Section sources**
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)
- [AdminPanelProvider.php:70-79](file://app/Providers/Filament/AdminPanelProvider.php#L70-L79)
- [delivery-note.blade.php:18](file://resources/views/pdf/delivery-note.blade.php#L18)
- [production-output-report.blade.php:25](file://resources/views/pdf/production-output-report.blade.php#L25)
- [document.blade.php:1-320](file://resources/views/deliveries/document.blade.php#L1-L320)
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)
- [ProductionOutputReportTest.php:32-49](file://tests/Feature/ProductionOutputReportTest.php#L32-L49)

## Performance Considerations
- Eager loading: Controllers preload necessary relationships to minimize database queries during PDF rendering.
- Optimized table layout: Float-based columns and explicit widths reduce layout recalculations in the PDF engine.
- Minimal DOM: PDF wrappers keep the HTML shell minimal to reduce parsing overhead.
- Print optimization: CSS properties like `page-break-inside: avoid` prevent content splitting across pages.
- Modern CSS: Box-sizing normalization and consistent spacing improve rendering performance.
- Efficient data processing: Production reports use service layer for optimized query building and aggregation.
- Locale-aware formatting: Number helper provides efficient number formatting without manual calculations.

Recommendations:
- Keep additional sections or images lightweight.
- Avoid heavy CSS animations or JavaScript in templates.
- Use conditional rendering to skip unnecessary blank rows when possible.
- Leverage the existing modern CSS patterns for consistency.
- Utilize service layers for complex data processing and aggregation.

## Troubleshooting Guide
Common issues and resolutions:

### Delivery Notes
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

### Production Output Reports
- Production report returns 404 error:
  - Ensure the user is authenticated before accessing the report endpoint.
  - Verify the route path `/laporan/hasil-produksi` is correct.

- Empty report despite having data:
  - Check that the filter parameters (division_id, production_batch_id, warehouse_id, from, until, search) are correctly passed.
  - Verify that the InventoryMovement records match the specified criteria.
  - Confirm that the ProductionOutputReportService is properly configured.

- Incorrect data in report sections:
  - Validate that the report service is aggregating data correctly by division and item.
  - Check that relationship data (item, productionBatch, warehouse) is properly loaded.
  - Verify that number formatting is working correctly with locale settings.

- Landscape orientation not applied:
  - Confirm that `setPaper('a4', 'landscape')` is called in the controller.
  - Check that the PDF template uses landscape-appropriate layouts and table widths.

- Print quality issues:
  - Verify that millimeter-based spacing is used consistently.
  - Ensure `page-break-inside: avoid` is applied to important sections.
  - Check that font sizes and colors are optimized for print.

Validation references:
- Feature tests assert that authenticated users can download PDFs and draft deliveries return 404.
- Tests verify proper page count for standard and long delivery notes.
- Production report tests validate filtering, aggregation, and presentation logic.

**Section sources**
- [DeliveryPdfTest.php:22-138](file://tests/Feature/DeliveryPdfTest.php#L22-L138)
- [ProductionOutputReportTest.php:32-49](file://tests/Feature/ProductionOutputReportTest.php#L32-L49)
- [ProductionOutputReportTest.php:51-152](file://tests/Feature/ProductionOutputReportTest.php#L51-L152)
- [DeliveryPdfController.php:11-19](file://app/Http/Controllers/DeliveryPdfController.php#L11-L19)
- [ProductionOutputReportPdfController.php:12-28](file://app/Http/Controllers/ProductionOutputReportPdfController.php#L12-L28)
- [document.blade.php:121-205](file://resources/views/deliveries/document.blade.php#L121-L205)

## Conclusion
The document system now features comprehensive support for both delivery notes and production output reports with professional formatting and improved print capabilities. The redesigned shared document template provides consistent presentation across web and PDF outputs with enhanced visual design. The new production output report template offers sophisticated data presentation with multiple summary sections, professional styling, and landscape orientation optimization. Both systems integrate seamlessly with DomPDF for secure, authenticated PDF generation. With comprehensive test coverage, optimized performance characteristics, and established patterns—eager-loading relationships, using optimized table layouts, applying print-specific style optimizations, and leveraging service layers for complex data processing—you can create new document templates and customize existing ones effectively while maintaining high-quality output standards.