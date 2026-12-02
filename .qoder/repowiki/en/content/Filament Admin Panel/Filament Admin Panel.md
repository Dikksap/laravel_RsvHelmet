# Filament Admin Panel

<cite>
**Referenced Files in This Document**
- [AdminPanelProvider.php](file://app/Providers/Filament/AdminPanelProvider.php)
- [brand-logo.blade.php](file://resources/views/filament/partials/brand-logo.blade.php)
- [auth-brand-panel.blade.php](file://resources/views/filament/partials/auth-brand-panel.blade.php)
- [auth-lockup.blade.php](file://resources/views/filament/partials/auth-lockup.blade.php)
- [Dashboard.php](file://app/Filament/Pages/Dashboard.php)
- [DaftarBarangEksternal.php](file://app/Filament/Pages/DaftarBarangEksternal.php)
- [daftar-barang-eksternal.blade.php](file://resources/views/filament/pages/daftar-barang-eksternal.blade.php)
- [DashboardStatsOverview.php](file://app/Filament/Widgets/DashboardStatsOverview.php)
- [InfiniteSelect.php](file://app/Filament/Forms/Components/InfiniteSelect.php)
- [theme.css](file://resources/css/filament/admin/theme.css)
- [ItemResource.php](file://app/Filament/Resources/Items/ItemResource.php)
- [ProductionBatchResource.php](file://app/Filament/Resources/ProductionBatches/ProductionBatchResource.php)
- [WarehouseResource.php](file://app/Filament/Resources/Warehouses/WarehouseResource.php)
- [StockOpnameResource.php](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php)
- [InventoryBalanceResource.php](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php)
- [OutOfStockItemsTable.php](file://app/Filament/Widgets/OutOfStockItemsTable.php)
- [RecentMovementsTable.php](file://app/Filament/Widgets/RecentMovementsTable.php)
- [BomBuilder.php](file://app/Filament/Pages/BomBuilder.php)
- [ItemComponentsRelationManager.php](file://app/Filament/Resources/Items/RelationManagers/ItemComponentsRelationManager.php)
- [LinesRelationManager.php](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php)
- [WarehouseStock.php](file://app/Filament/Pages/WarehouseStock.php)
- [WarehouseStockDetail.php](file://app/Filament/Pages/WarehouseStockDetail.php)
- [InventoryBalanceSummary.php](file://app/Filament/Pages/InventoryBalanceSummary.php)
- [StockCard.php](file://app/Filament/Pages/StockCard.php)
- [warehouse-stock.blade.php](file://resources/views/filament/pages/warehouse-stock.blade.php)
- [warehouse-stock-detail.blade.php](file://resources/views/filament/pages/warehouse-stock-detail.blade.php)
- [inventory-balance-summary.blade.php](file://resources/views/filament/pages/inventory-balance-summary.blade.php)
- [stock-card.blade.php](file://resources/views/filament/pages/stock-card.blade.php)
- [DeliveryResource.php](file://app/Filament/Resources/Deliveries/DeliveryResource.php)
- [CreateDelivery.php](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php)
- [ListDeliveries.php](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php)
- [ViewDelivery.php](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php)
- [LinesRelationManager.php](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php)
- [MovementsRelationManager.php](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php)
- [Delivery.php](file://app/Models/Delivery.php)
- [DeliveryLine.php](file://app/Models/DeliveryLine.php)
- [DeliveryService.php](file://app/Services/DeliveryService.php)
- [DeliveryPdfController.php](file://app/Http/Controllers/DeliveryPdfController.php)
- [delivery-note.blade.php](file://resources/views/pdf/delivery-note.blade.php)
- [document.blade.php](file://resources/views/deliveries/document.blade.php)
- [ViewStockOpname.php](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php)
- [StockOpnameService.php](file://app/Services/StockOpnameService.php)
- [ProductionBatch.php](file://app/Models/ProductionBatch.php)
- [ItemRequest.php](file://app/Models/ItemRequest.php)
- [ItemRequestLine.php](file://app/Models/ItemRequestLine.php)
- [ItemRequestService.php](file://app/Services/ItemRequestService.php)
- [ItemRequestResource.php](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php)
- [EditItemRequest.php](file://app/Filament/Resources/ItemRequests/Pages/EditItemRequest.php)
- [ListItemRequests.php](file://app/Filament/Resources/ItemRequests/Pages/ListItemRequests.php)
- [ItemRequestForm.php](file://app/Livewire/ItemRequestForm.php)
</cite>

## Update Summary
**Changes Made**
- Updated branding configuration from 'RSV Helmet' to 'RSV Core System' throughout the admin panel
- Enhanced brand logo implementation with custom height and SVG assets for light/dark themes
- Integrated new favicon using asset('images/brand/favicon.svg')
- Updated authentication interface with branded logos instead of text-based branding
- Modified theme CSS to support RSV Core System branding with proper logo variants
- Updated all partial views to use new branding assets and terminology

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
10. [Appendices](#appendices)

## Introduction
This document explains the comprehensive Filament admin panel implementation for inventory, production, master data, delivery management, and enhanced item request approval workflows. The system includes a complete authentication system with modern branding, full CRUD resources for all business entities, custom pages for complex workflows, import/export functionality, custom form components, streamlined analytics widgets, and enhanced delivery management with professional document generation. The panel provides enhanced warehouse stock management with dedicated pages for per-warehouse stock viewing, inventory balance summaries, and stock card tracking. It also includes advanced external barang integration with batch synchronization capabilities, comprehensive delivery workflow management with stock movement tracking, and sophisticated item request approval system with over-approval scenarios and proper inventory validation during transfer processes. The system features a complete branding overhaul from 'RSV Helmet' to 'RSV Core System' with custom logos, favicon integration, and professional authentication interfaces.

## Project Structure
The admin panel is configured through a single provider that registers navigation groups, discovers resources and widgets, mounts custom pages, and applies theme and middleware. Resources are organized by domain under Filament/Resources with associated Pages and RelationManagers. Custom form components live under Filament/Forms/Components, and dashboard widgets under Filament/Widgets. The system includes specialized warehouse management pages under Filament/Pages for enhanced inventory control, external barang integration, comprehensive delivery management with PDF generation capabilities, and advanced item request approval workflows. Styling is centralized in a Vite-managed CSS file with comprehensive branding support.

```mermaid
graph TB
Provider["AdminPanelProvider"] --> NavGroups["Navigation Groups<br/>Gudang, Permintaan Barang, Produksi, Pengiriman, Integrasi Eksternal, Data Master"]
Provider --> NavItems["Navigation Items<br/>Halaman Utama"]
Provider --> DiscoverResources["Discover Resources"]
Provider --> DiscoverPages["Discover Pages"]
Provider --> DiscoverWidgets["Discover Widgets"]
Provider --> Theme["Vite Theme<br/>admin/theme.css"]
Provider --> Middleware["Middleware Stack"]
Provider --> DeliveryRoutes["Delivery PDF Routes"]
Provider --> Branding["Branding Configuration<br/>RSV Core System Logo & Favicon"]
Branding --> Logo["Custom Brand Logo<br/>1.75rem Height"]
Branding --> Favicon["Favicon Integration<br/>images/brand/favicon.svg"]
Branding --> AuthPartial["Auth Branding Partials<br/>Logo Variants"]
DashboardPage["Simplified Dashboard Page"] --> EssentialWidgets["Essential Widgets<br/>DashboardStatsOverview, OutOfStockItemsTable, RecentMovementsTable"]
ExternalBarangIntegration["External Barang Integration"] --> DaftarBarangEksternal["Enhanced DaftarBarangEksternal Page"]
DeliveryManagement["Delivery Management System"] --> DeliveryResource["Delivery Resource & Pages"]
DeliveryResource --> DeliveryService["Delivery Service Layer"]
DeliveryService --> StockMovementService["Stock Movement Integration"]
WarehousePages["Warehouse Stock Pages"] --> InventoryIntegration["Inventory Management Integration"]
ItemRes["Item Resource"] --> BomLink["BOM Builder Link"]
BomPage["BOM Builder Page"] --> BOMTree["Composition Tree & Shopping List"]
AuthSystem["Authentication System"] --> LoginCustom["Custom Login Page"]
ImportExport["Import/Export System"] --> BulkOperations["Bulk Operations"]
ItemRequestApproval["Enhanced Item Request Approval"] --> ApprovalSchema["Advanced Approval Schema<br/>Over-approval Support"]
ApprovalSchema --> InventoryValidation["Real-time Inventory Validation"]
ApprovalSchema --> BulkApproval["Bulk Approval with Quantity Distribution"]
```

**Diagram sources**
- [AdminPanelProvider.php:31-110](file://app/Providers/Filament/AdminPanelProvider.php#L31-L110)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)
- [auth-lockup.blade.php:1-17](file://resources/views/filament/partials/auth-lockup.blade.php#L1-L17)

**Section sources**
- [AdminPanelProvider.php:31-110](file://app/Providers/Filament/AdminPanelProvider.php#L31-L110)

## Core Components
- Panel configuration and registration:
  - Default panel id and path, login page, primary color, Vite theme, SPA mode, relation manager behavior, navigation groups, discovery of resources/pages/widgets, registered widgets, render hooks, and middleware stack.
  - **Updated Branding**: Configured brand name as 'RSV Core System', custom brand logo height of 1.75rem, and integrated new favicon using asset('images/brand/favicon.svg').
- Authentication system:
  - Custom login page with modern branding integration using SVG logos instead of text-based branding.
  - **Enhanced Branding**: Uses brand-logo partial with light/dark variants and auth-brand-panel partials for professional authentication experience.
- **Enhanced Dashboard with Stats Overview**:
  - Comprehensive statistics dashboard showing total items, daily transactions, running batches, and pending requests with direct navigation links.
- **Enhanced External Barang Integration**:
  - DaftarBarangEksternal page with comprehensive form interface for filtering external barang data by date range and status, batch synchronization capabilities, and variant mapping management.
- **Comprehensive Delivery Management System**:
  - Complete delivery workflow with draft creation, line item management, stock validation, shipping operations, and cancellation handling.
  - Professional PDF generation for delivery notes with company letterhead and signature sections.
  - Real-time stock availability checking and inventory movement tracking.
- **Enhanced Item Request Approval System**:
  - Advanced approval schema supporting over-approval scenarios where approved quantities can exceed requested amounts.
  - Real-time inventory validation during transfer process ensuring stock availability before processing approvals.
  - Sophisticated bulk approval functionality that combines same items across multiple requests with intelligent quantity distribution.
  - Partial approval support with detailed rejection notes and per-line decision tracking.
  - Navigation badges showing pending request counts with warning colors for better visibility.
- Custom form component InfiniteSelect:
  - Extends base infinite select to support paginated options and search results via exposed methods.
- Key resources:
  - Items: forms with sections, infinite select for parent item, table columns, filters, bulk export, and link to BOM builder.
  - Production Batches: status badge, planned quantity aggregation, warehouse selection, view/edit/delete actions, infinite list.
  - Warehouses: basic CRUD, counts of balances, infinite list.
  - Stock Opnames: draft badges, progress counters, difference indicators, date range filter, view-only for non-drafts, infinite list.
  - Inventory Balances: stock status, low-stock warning badge, bulk transfer action with validation and service integration, infinite list.
  - Deliveries: comprehensive delivery management with status tracking, line item management, stock validation, and PDF generation.
  - **Item Requests**: advanced approval workflows with over-approval support, inventory validation, bulk approval with quantity distribution, and comprehensive status tracking.
- **Enhanced warehouse stock pages**:
  - WarehouseStock: Main entry point for per-warehouse stock viewing with navigation badge showing low stock items.
  - WarehouseStockDetail: Detailed stock listing per warehouse with summary statistics and filtering capabilities.
  - InventoryBalanceSummary: Comprehensive inventory overview across all warehouses with advanced filtering.
  - StockCard: Transaction history with running balance calculations and production batch tracking.
- **Streamlined dashboard widgets**:
  - DashboardStatsOverview: Comprehensive statistics overview with key metrics and navigation links.
  - OutOfStockItemsTable: Displays items with zero or minimum stock levels.
  - RecentMovementsTable: Shows recent inventory transactions with type indicators.

**Section sources**
- [AdminPanelProvider.php:31-110](file://app/Providers/Filament/AdminPanelProvider.php#L31-L110)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)
- [auth-lockup.blade.php:1-17](file://resources/views/filament/partials/auth-lockup.blade.php#L1-L17)
- [Dashboard.php:7-15](file://app/Filament/Pages/Dashboard.php#L7-L15)
- [DaftarBarangEksternal.php:34-464](file://app/Filament/Pages/DaftarBarangEksternal.php#L34-L464)
- [DashboardStatsOverview.php:16-47](file://app/Filament/Widgets/DashboardStatsOverview.php#L16-L47)
- [InfiniteSelect.php:9-41](file://app/Filament/Forms/Components/InfiniteSelect.php#L9-L41)
- [ItemResource.php:55-278](file://app/Filament/Resources/Items/ItemResource.php#L55-L278)
- [ProductionBatchResource.php:33-196](file://app/Filament/Resources/ProductionBatches/ProductionBatchResource.php#L33-L196)
- [WarehouseResource.php:26-130](file://app/Filament/Resources/Warehouses/WarehouseResource.php#L26-L130)
- [StockOpnameResource.php:27-205](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L27-L205)
- [InventoryBalanceResource.php:43-445](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L43-L445)
- [DeliveryResource.php:30-225](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L225)
- [ItemRequestResource.php:46-831](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L46-L831)
- [WarehouseStock.php:15-89](file://app/Filament/Pages/WarehouseStock.php#L15-L89)
- [WarehouseStockDetail.php:19-149](file://app/Filament/Pages/WarehouseStockDetail.php#L19-L149)
- [InventoryBalanceSummary.php:22-243](file://app/Filament/Pages/InventoryBalanceSummary.php#L22-L243)
- [StockCard.php:17-128](file://app/Filament/Pages/StockCard.php#L17-L128)
- [OutOfStockItemsTable.php:13-64](file://app/Filament/Widgets/OutOfStockItemsTable.php#L13-L64)
- [RecentMovementsTable.php:13-79](file://app/Filament/Widgets/RecentMovementsTable.php#L13-L79)

## Architecture Overview
The admin panel follows a layered structure:
- Provider layer configures the panel, navigation, discovery, widgets, and middleware with comprehensive branding support.
- Authentication layer provides secure access with modern branded interfaces using SVG logos and professional styling.
- Pages provide custom UI beyond standard CRUD, such as the enhanced dashboard, external barang integration, BOM builder, enhanced warehouse stock management interfaces, comprehensive delivery management, and advanced item request approval workflows.
- Resources encapsulate model-specific forms, tables, filters, actions, and relations.
- Services handle complex business logic with transactional integrity including sophisticated approval workflows and inventory validation.
- Widgets deliver essential dashboard analytics using services.
- Custom form components extend Filament's capabilities for large datasets.

```mermaid
classDiagram
class AdminPanelProvider {
+panel(panel)
+brandName()
+brandLogo()
+brandLogoHeight()
+favicon()
}
class AuthSystem {
+Login()
+branding()
+lockup()
+brandLogo()
}
class BrandLogo {
+onLight()
+onDark()
+assetPath()
}
class AuthBrandPanel {
+brandMark()
+brandName()
+features()
+copyright()
}
class AuthLockup {
+markOnLight()
+markOnDark()
+cardName()
}
class Dashboard {
+getColumns()
}
class DashboardStatsOverview {
+getStats()
}
class DaftarBarangEksternal {
+filterForm(schema)
+applyFilter()
+resetFilter()
+getGroupedData(apiService)
+externalBatchPreview(get)
}
class DeliveryResource {
+form(schema)
+table(table)
+getRelations()
+getPages()
+statusColor(status)
}
class CreateDelivery {
+handleRecordCreation(data)
+getRedirectUrl()
}
class ListDeliveries {
+getHeaderActions()
}
class ViewDelivery {
+infolist(schema)
+getHeaderActions()
+setBatchAction()
}
class ViewStockOpname {
+infolist(schema)
+getHeaderActions()
+setBatchAction()
}
class LinesRelationManager {
+table(table)
+ownerIsDraft()
+availableStockFor(itemId)
+balanceFor(itemId)
}
class MovementsRelationManager {
+table(table)
}
class DeliveryService {
+create(attributes)
+ship(delivery)
+cancel(delivery)
+updateBatch(delivery, batchId)
}
class StockOpnameService {
+post(opname)
+cancel(opname)
+updateBatch(opname, batchId)
}
class ItemRequestService {
+approve(itemRequest, attributes)
+reject(itemRequest, reason)
+resolveStatus(lines)
}
class ItemRequestResource {
+approveAction()
+rejectAction()
+approveBulkAction()
+approvalSchema(withRequestColumn)
+approvalRepeater(withRequestColumn)
+distributeApprovalRow(row)
}
class EditItemRequest {
+getHeaderActions()
}
class ListItemRequests {
+getHeaderActions()
}
class ItemRequestForm {
+submit()
+addLine()
+removeLine(index)
+selectItem(index, itemId)
}
class WarehouseStock {
+getWarehouses()
+getNavigationBadge()
+getHeaderActions()
}
class WarehouseStockDetail {
+mount(warehouse)
+getSummary()
+table(table)
}
class InventoryBalanceSummary {
+getStockStats()
+table(table)
+getStockSummaryQuery()
}
class StockCard {
+table(table)
}
class ItemResource {
+form(schema)
+table(table)
+getRelations()
+getPages()
}
class ProductionBatchResource {
+form(schema)
+table(table)
+getRelations()
+getPages()
}
class WarehouseResource {
+form(schema)
+table(table)
+getRelations()
+getPages()
}
class StockOpnameResource {
+form(schema)
+table(table)
+getRelations()
+getPages()
}
class InventoryBalanceResource {
+form(schema)
+table(table)
+transferBulkAction()
+getPages()
}
class OutOfStockItemsTable {
+table(table)
}
class RecentMovementsTable {
+table(table)
}
class InfiniteSelect {
+getOptionsForJs()
+getSearchResultsForJs(search)
}
class BomBuilder {
+mount()
+form(schema)
+save()
+exportCsv()
}
AdminPanelProvider --> Dashboard : "registers"
AdminPanelProvider --> DashboardStatsOverview : "registers widget"
AdminPanelProvider --> AuthSystem : "configures"
AdminPanelProvider --> BrandLogo : "uses"
AdminPanelProvider --> AuthBrandPanel : "renders"
AdminPanelProvider --> AuthLockup : "renders"
AdminPanelProvider --> DaftarBarangEksternal : "discovers"
AdminPanelProvider --> DeliveryResource : "discovers"
AdminPanelProvider --> ItemRequestResource : "discovers"
AdminPanelProvider --> WarehouseStock : "discovers"
AdminPanelProvider --> WarehouseStockDetail : "discovers"
AdminPanelProvider --> InventoryBalanceSummary : "discovers"
AdminPanelProvider --> StockCard : "discovers"
AdminPanelProvider --> ItemResource : "discovers"
AdminPanelProvider --> ProductionBatchResource : "discovers"
AdminPanelProvider --> WarehouseResource : "discovers"
AdminPanelProvider --> StockOpnameResource : "discovers"
AdminPanelProvider --> InventoryBalanceResource : "discovers"
AdminPanelProvider --> OutOfStockItemsTable : "registers widget"
AdminPanelProvider --> RecentMovementsTable : "registers widget"
DeliveryResource --> CreateDelivery : "routes to"
DeliveryResource --> ListDeliveries : "routes to"
DeliveryResource --> ViewDelivery : "routes to"
DeliveryResource --> LinesRelationManager : "relation manager"
DeliveryResource --> MovementsRelationManager : "relation manager"
CreateDelivery --> DeliveryService : "uses"
ViewDelivery --> DeliveryService : "uses"
ViewDelivery --> LinesRelationManager : "uses"
ViewDelivery --> MovementsRelationManager : "uses"
ViewStockOpname --> StockOpnameService : "uses"
ItemRequestResource --> ItemRequestService : "uses"
EditItemRequest --> ItemRequestResource : "uses"
ListItemRequests --> ItemRequestResource : "uses"
ItemRequestForm --> ItemRequestService : "uses"
ItemResource --> InfiniteSelect : "uses"
InventoryBalanceResource --> InfiniteSelect : "uses"
BomBuilder --> InfiniteSelect : "uses"
DaftarBarangEksternal --> InfiniteSelect : "uses"
WarehouseStock --> InventoryBalanceResource : "links to"
WarehouseStockDetail --> InventoryBalanceResource : "links to"
InventoryBalanceSummary --> WarehouseStock : "links to"
```

**Diagram sources**
- [AdminPanelProvider.php:31-110](file://app/Providers/Filament/AdminPanelProvider.php#L31-L110)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)
- [auth-lockup.blade.php:1-17](file://resources/views/filament/partials/auth-lockup.blade.php#L1-L17)
- [Dashboard.php:7-15](file://app/Filament/Pages/Dashboard.php#L7-L15)
- [DashboardStatsOverview.php:16-47](file://app/Filament/Widgets/DashboardStatsOverview.php#L16-L47)
- [DaftarBarangEksternal.php:34-464](file://app/Filament/Pages/DaftarBarangEksternal.php#L34-L464)
- [DeliveryResource.php:30-225](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L225)
- [CreateDelivery.php:11-35](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L11-L35)
- [ListDeliveries.php:9-20](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php#L9-L20)
- [ViewDelivery.php:19-222](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L19-L222)
- [ViewStockOpname.php:20-184](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L20-L184)
- [LinesRelationManager.php:26-191](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L191)
- [MovementsRelationManager.php:10-57](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L57)
- [DeliveryService.php:15-192](file://app/Services/DeliveryService.php#L15-L192)
- [StockOpnameService.php:144-162](file://app/Services/StockOpnameService.php#L144-L162)
- [ItemRequestService.php:22-254](file://app/Services/ItemRequestService.php#L22-L254)
- [ItemRequestResource.php:274-831](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L274-L831)
- [EditItemRequest.php:8-20](file://app/Filament/Resources/ItemRequests/Pages/EditItemRequest.php#L8-L20)
- [ListItemRequests.php:8-17](file://app/Filament/Resources/ItemRequests/Pages/ListItemRequests.php#L8-L17)
- [ItemRequestForm.php:23-316](file://app/Livewire/ItemRequestForm.php#L23-L316)
- [WarehouseStock.php:15-89](file://app/Filament/Pages/WarehouseStock.php#L15-L89)
- [WarehouseStockDetail.php:19-149](file://app/Filament/Pages/WarehouseStockDetail.php#L19-L149)
- [InventoryBalanceSummary.php:22-243](file://app/Filament/Pages/InventoryBalanceSummary.php#L22-L243)
- [StockCard.php:17-128](file://app/Filament/Pages/StockCard.php#L17-L128)
- [ItemResource.php:37-298](file://app/Filament/Resources/Items/ItemResource.php#L37-L298)
- [ProductionBatchResource.php:33-196](file://app/Filament/Resources/ProductionBatches/ProductionBatchResource.php#L33-L196)
- [WarehouseResource.php:26-130](file://app/Filament/Resources/Warehouses/WarehouseResource.php#L26-L130)
- [StockOpnameResource.php:27-205](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L27-L205)
- [InventoryBalanceResource.php:43-445](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L43-L445)
- [OutOfStockItemsTable.php:13-64](file://app/Filament/Widgets/OutOfStockItemsTable.php#L13-L64)
- [RecentMovementsTable.php:13-79](file://app/Filament/Widgets/RecentMovementsTable.php#L13-L79)
- [InfiniteSelect.php:9-41](file://app/Filament/Forms/Components/InfiniteSelect.php#L9-L41)
- [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42)

## Detailed Component Analysis

### Panel Configuration and Navigation
- The panel sets default id/path, login page, primary color, Vite theme, SPA mode, and disables read-only relation managers on resource view pages by default.
- **Updated Branding Configuration**: 
  - Brand name set to 'RSV Core System' replacing previous 'RSV Helmet' branding
  - Custom brand logo implemented with 1.75rem height for optimal display
  - Favicon integrated using asset('images/brand/favicon.svg') for consistent branding
  - Brand logo uses SVG assets with light/dark variants for different contexts
- Navigation groups: Gudang, Permintaan Barang, Produksi, **Pengiriman**, Integrasi Eksternal, Data Master (all collapsible).
- **Enhanced navigation items**: Added "Halaman Utama" (Main Page) navigation item with external link icon pointing to the main application URL.
- Discovery: resources, pages, and widgets are auto-discovered; specific widgets are explicitly registered including the new DashboardStatsOverview.
- **Delivery PDF Routes**: Registered authenticated routes for delivery note PDF generation at `/pengiriman/{delivery}/surat-jalan`.
- Render hooks inject branding and lockup partials into auth layouts and append an SPA fix script at body end.
- Middleware includes encryption, session handling, CSRF protection, binding substitution, and Filament-specific middleware.

```mermaid
flowchart TD
Start([Panel Boot]) --> Config["Set id, path, login, colors, theme, SPA"]
Config --> Branding["Configure Branding<br/>RSV Core System"]
Branding --> Logo["Set brand logo<br/>1.75rem height"]
Branding --> Favicon["Set favicon<br/>images/brand/favicon.svg"]
Logo --> Nav["Define navigation groups"]
Nav --> NavItems["Add Halaman Utama navigation item"]
NavItems --> DeliveryRoutes["Register delivery PDF routes"]
DeliveryRoutes --> Discover["Discover resources/pages/widgets"]
Discover --> Widgets["Register essential dashboard widgets<br/>DashboardStatsOverview, RecentMovementsTable, OutOfStockItemsTable"]
Widgets --> Hooks["Render hooks for branding and SPA fix"]
Hooks --> Middleware["Apply request middleware"]
Middleware --> End([Ready])
```

**Diagram sources**
- [AdminPanelProvider.php:31-110](file://app/Providers/Filament/AdminPanelProvider.php#L31-L110)

**Section sources**
- [AdminPanelProvider.php:31-110](file://app/Providers/Filament/AdminPanelProvider.php#L31-L110)

### Authentication System
- **Updated**: Custom login page integrated with modern branding and professional lockup partials.
- **Enhanced Branding**: Now uses SVG logos instead of text-based branding with light/dark variants for different contexts.
- **Professional Interface**: Features brand mark, company name display, feature list, and copyright information.
- Authentication middleware ensures secure access to all admin features.
- Branding elements include company logo, lockup mark, and feature list display with responsive design.

**Section sources**
- [AdminPanelProvider.php:82-107](file://app/Providers/Filament/AdminPanelProvider.php#L82-L107)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)
- [auth-lockup.blade.php:1-17](file://resources/views/filament/partials/auth-lockup.blade.php#L1-L17)

### Enhanced Dashboard with Stats Overview
- **Updated**: Now provides comprehensive statistics dashboard with key business metrics.
- DashboardStatsOverview widget displays total items, daily transactions, running production batches, and pending item requests.
- Each statistic includes icons, colors, descriptions, and direct navigation links to relevant resources.
- Single-column layout optimized for mobile responsiveness.

```mermaid
sequenceDiagram
participant User as "User"
participant Dashboard as "Enhanced Dashboard"
participant StatsWidget as "DashboardStatsOverview"
User->>Dashboard : Open dashboard
Dashboard-->>User : Render single-column layout
Dashboard->>StatsWidget : Load statistics
StatsWidget-->>User : Display key metrics with navigation
```

**Diagram sources**
- [Dashboard.php:7-15](file://app/Filament/Pages/Dashboard.php#L7-L15)
- [DashboardStatsOverview.php:16-47](file://app/Filament/Widgets/DashboardStatsOverview.php#L16-L47)

**Section sources**
- [Dashboard.php:7-15](file://app/Filament/Pages/Dashboard.php#L7-L15)
- [DashboardStatsOverview.php:16-47](file://app/Filament/Widgets/DashboardStatsOverview.php#L16-L47)

### Enhanced External Barang Integration

#### DaftarBarangEksternal Page
- **Enhanced**: Comprehensive external barang management page with advanced filtering and batch synchronization capabilities.
- **New Form Interface**: Replaces toggle switches with structured form components including date range pickers and status filters.
- **Improved Validation**: Robust validation for batch synchronization operations with detailed error handling.
- **Better User Experience**: Compact filter section, real-time preview of batch synchronization, and comprehensive status tracking.

Key Features:
- **Advanced Filtering**: Date range selection (tanggal_awal/tanggal_akhir) and status filtering with dynamic options from API service.
- **Grouped Data Display**: Organizes external barang data by production date with comprehensive statistics including total units, finish goods, register count, and synced quantities.
- **Batch Synchronization**: Advanced form for synchronizing stock from external API with production batch linking, warehouse destination selection, and unit limits.
- **Variant Mapping**: Modal interface for mapping external variants to internal RSV items using InfiniteSelect for large option sets.
- **Real-time Preview**: Live preview of batch output showing unit counts, mapped items, and unmapped variants before synchronization.

```mermaid
flowchart TD
A["Open DaftarBarangEksternal"] --> B["Load filter form"]
B --> C{"Date range selected?"}
C --> |Yes| D["Apply date filters"]
C --> |No| E["Show all dates"]
D --> F["Load grouped data"]
E --> F
F --> G["Display statistics cards"]
G --> H["Render grouped table"]
H --> I{"Sync action?"}
I --> |Yes| J["Open sync modal"]
J --> K["Validate inputs"]
K --> L["Preview batch output"]
L --> M["Execute synchronization"]
M --> N["Show success notification"]
```

**Diagram sources**
- [DaftarBarangEksternal.php:84-105](file://app/Filament/Pages/DaftarBarangEksternal.php#L84-L105)
- [DaftarBarangEksternal.php:261-426](file://app/Filament/Pages/DaftarBarangEksternal.php#L261-L426)
- [daftar-barang-eksternal.blade.php:1-151](file://resources/views/filament/pages/daftar-barang-eksternal.blade.php#L1-L151)

**Section sources**
- [DaftarBarangEksternal.php:34-464](file://app/Filament/Pages/DaftarBarangEksternal.php#L34-L464)
- [daftar-barang-eksternal.blade.php:1-151](file://resources/views/filament/pages/daftar-barang-eksternal.blade.php#L1-L151)

### Comprehensive Delivery Management System

#### Delivery Resource
- **New**: Complete delivery management resource with comprehensive form interface, advanced table functionality, and status tracking.
- **Form Interface**: Structured form with warehouse selection, recipient information, delivery date, and notes with proper validation.
- **Advanced Table**: Displays delivery code, recipient, warehouse, line count, status badges with color coding, delivery date, shipped timestamp, creator info, and creation date.
- **Status Management**: Draft, shipped, and cancelled states with appropriate color coding and user feedback.
- **PDF Generation**: Integrated print delivery note functionality for shipped deliveries.
- **Navigation Badge**: Shows count of draft deliveries with warning color and tooltip.

```mermaid
flowchart TD
A["Open Deliveries"] --> B["Load deliveries with line counts"]
B --> C["Display status badges with colors"]
C --> D{"Status check"}
D --> |Draft| E["Allow delete action"]
D --> |Shipped| F["Enable print delivery note"]
D --> |Cancelled| G["Show cancelled state"]
E --> H["Navigate to create/view"]
F --> I["Generate PDF"]
G --> J["End"]
```

**Diagram sources**
- [DeliveryResource.php:102-197](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L102-L197)

**Section sources**
- [DeliveryResource.php:30-225](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L225)

#### Delivery Pages

##### CreateDelivery Page
- **New**: Custom create page that delegates to DeliveryService for transactional record creation.
- Handles warehouse selection, recipient name, delivery date, and notes.
- Redirects to view page after successful creation.

##### ListDeliveries Page
- **New**: Infinite scroll list page with create action header button.
- Provides clean interface for browsing and managing deliveries.

##### ViewDelivery Page
- **New**: Comprehensive view page with infolist displaying all delivery information.
- **Header Actions**: Edit note, print delivery note, set batch, ship delivery, cancel delivery, and delete actions.
- **Shipping Workflow**: Validates stock availability, creates inventory movements, and updates delivery status.
- **Cancellation Logic**: Handles both draft and shipped cancellations with appropriate stock adjustments.
- **'Set Batch' Modal Dialog**: New modal dialog allowing users to assign production batches to draft deliveries with searchable select dropdown and immediate feedback notifications.

```mermaid
sequenceDiagram
participant User as "User"
participant ViewDelivery as "ViewDelivery"
participant SetBatchModal as "Set Batch Modal"
participant DeliveryService as "DeliveryService"
participant StockMovementService as "StockMovementService"
User->>ViewDelivery : Click "Atur batch" action
ViewDelivery->>SetBatchModal : Open modal with production batch select
SetBatchModal->>SetBatchModal : Show searchable dropdown with available batches
User->>SetBatchModal : Select production batch
SetBatchModal->>DeliveryService : updateBatch(delivery, batchId)
DeliveryService->>DeliveryService : Validate draft status and batch selection
DeliveryService-->>SetBatchModal : Success or validation error
SetBatchModal-->>User : Show immediate feedback notification
```

**Diagram sources**
- [ViewDelivery.php:107-145](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L107-L145)
- [DeliveryService.php:127-145](file://app/Services/DeliveryService.php#L127-L145)

**Section sources**
- [CreateDelivery.php:11-35](file://app/Filament/Resources/Deliveries/Pages/CreateDelivery.php#L11-L35)
- [ListDeliveries.php:9-20](file://app/Filament/Resources/Deliveries/Pages/ListDeliveries.php#L9-L20)
- [ViewDelivery.php:19-222](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L19-L222)

#### Delivery Relation Managers

##### LinesRelationManager
- **New**: Advanced relation manager for delivery line items with real-time stock validation.
- **Stock Availability**: Shows available stock for each item based on warehouse inventory.
- **Smart Item Selection**: Uses InfiniteSelect to show only items with available stock in the source warehouse.
- **Inline Editing**: Allows quantity and note editing for draft deliveries.
- **Validation**: Prevents adding duplicate items and validates stock availability.

##### MovementsRelationManager
- **New**: Read-only relation manager showing inventory movements created by the delivery.
- **Movement Tracking**: Displays timestamps, movement types, item details, quantities, and warehouse information.
- **Visual Indicators**: Color-codes incoming/outgoing movements with appropriate badges.

```mermaid
flowchart TD
A["Open Delivery Lines"] --> B["Load items with stock availability"]
B --> C["Filter items by warehouse stock"]
C --> D["Display available stock column"]
D --> E{"Add/Edit/Delete?"}
E --> |Add| F["Show InfiniteSelect with available items"]
E --> |Edit| G["Update quantity/note"]
E --> |Delete| H["Remove line item"]
F --> I["Validate stock availability"]
G --> J["Save changes"]
H --> K["Confirm deletion"]
```

**Diagram sources**
- [LinesRelationManager.php:37-157](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L37-L157)
- [MovementsRelationManager.php:16-55](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L16-L55)

**Section sources**
- [LinesRelationManager.php:26-191](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L26-L191)
- [MovementsRelationManager.php:10-57](file://app/Filament/Resources/Deliveries/RelationManagers/MovementsRelationManager.php#L10-L57)

#### Delivery Service Layer
- **New**: Centralized service layer handling all delivery business logic with transactional integrity.
- **Create Operation**: Creates draft deliveries with automatic code generation.
- **Ship Operation**: Validates stock availability, creates inventory movements, and updates delivery status.
- **Cancel Operation**: Handles both draft and shipped cancellations with appropriate stock adjustments.
- **Update Batch Operation**: Updates production batch assignment for draft deliveries with validation.
- **Error Handling**: Comprehensive validation with user-friendly error messages.

```mermaid
sequenceDiagram
participant Service as "DeliveryService"
participant DB as "Database"
participant StockService as "StockMovementService"
Note over Service : Update Batch Operation Flow
Service->>DB : Lock delivery row
DB-->>Service : Return locked delivery
Service->>Service : Validate draft status
Service->>DB : Validate batch selection
DB-->>Service : Return validated batch
Service->>DB : Update production_batch_id
DB-->>Service : Confirm update
Service-->>Service : Return updated delivery
```

**Diagram sources**
- [DeliveryService.php:127-145](file://app/Services/DeliveryService.php#L127-L145)

**Section sources**
- [DeliveryService.php:15-192](file://app/Services/DeliveryService.php#L15-L192)

#### Delivery PDF Generation
- **New**: Professional PDF generation for delivery notes with company letterhead and signature sections.
- **Controller**: DeliveryPdfController handles PDF generation with proper authorization checks.
- **Template**: Comprehensive Blade template with professional styling, company branding, and signature areas.
- **Document Structure**: Includes company header, delivery information, item details, notes, and signature sections.

```mermaid
flowchart TD
A["Request PDF"] --> B["DeliveryPdfController"]
B --> C{"Delivery is shipped?"}
C --> |No| D["Return 404"]
C --> |Yes| E["Load delivery with relationships"]
E --> F["Generate PDF with template"]
F --> G["Stream PDF download"]
```

**Diagram sources**
- [DeliveryPdfController.php:9-22](file://app/Http/Controllers/DeliveryPdfController.php#L9-L22)
- [delivery-note.blade.php:1-21](file://resources/views/pdf/delivery-note.blade.php#L1-L21)
- [document.blade.php:1-327](file://resources/views/deliveries/document.blade.php#L1-L327)

**Section sources**
- [DeliveryPdfController.php:9-22](file://app/Http/Controllers/DeliveryPdfController.php#L9-L22)
- [delivery-note.blade.php:1-21](file://resources/views/pdf/delivery-note.blade.php#L1-L21)
- [document.blade.php:1-327](file://resources/views/deliveries/document.blade.php#L1-L327)

### Enhanced Item Request Approval System

#### Item Request Resource
- **Enhanced**: Comprehensive item request management with advanced approval workflows and over-approval support.
- **Advanced Approval Schema**: Supports over-approval scenarios where approved quantities can exceed requested amounts with proper inventory validation during transfer process.
- **Sophisticated Bulk Approval**: Combines same items across multiple requests with intelligent quantity distribution and allocation strategies.
- **Real-time Inventory Validation**: Ensures stock availability before processing approvals with comprehensive validation rules.
- **Navigation Badges**: Shows pending request counts with warning colors for better visibility and quick identification.

Key Features:
- **Over-approval Support**: Allows approved quantities to exceed requested amounts while maintaining proper inventory validation during transfer.
- **Partial Approval Handling**: Supports partial approvals with detailed rejection notes and per-line decision tracking.
- **Bulk Approval Intelligence**: Automatically combines identical items across multiple requests and distributes approved quantities intelligently.
- **Inventory Validation**: Real-time stock availability checking ensures transfers only proceed when sufficient inventory exists.
- **Status Management**: Comprehensive status tracking including pending, processing, completed, partial, and rejected states.

```mermaid
flowchart TD
A["Open Item Requests"] --> B["Load requests with navigation badge"]
B --> C["Display status badges with colors"]
C --> D{"Status check"}
D --> |Pending| E["Show approve/reject actions"]
D --> |Completed| F["Show completed state"]
D --> |Rejected| G["Show rejected state"]
E --> H["Open approval modal"]
H --> I["Validate inventory availability"]
I --> J["Process approval with over-approval support"]
J --> K["Transfer inventory if approved"]
K --> L["Update request status"]
```

**Diagram sources**
- [ItemRequestResource.php:153-271](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L153-L271)

**Section sources**
- [ItemRequestResource.php:46-831](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L46-L831)

#### Approval Workflow

##### Approve Action
- **Enhanced**: Advanced approval modal with comprehensive form interface supporting over-approval scenarios.
- **Form Interface**: Structured form with origin/destination warehouse display, line-by-line approval decisions, and rejection notes.
- **Over-approval Support**: Allows approved quantities to exceed requested amounts while validating against actual inventory availability.
- **Real-time Validation**: Checks stock availability and provides immediate feedback on approval feasibility.
- **Transaction Processing**: Uses database locking and transactions to ensure data consistency during approval processing.

##### Reject Action
- **Enhanced**: Streamlined rejection workflow with mandatory rejection notes and comprehensive validation.
- **Validation**: Ensures rejection reasons are provided and properly formatted.
- **Status Updates**: Updates both request and line-level statuses appropriately without affecting inventory.

##### Bulk Approval Action
- **Enhanced**: Sophisticated bulk approval system that combines identical items across multiple requests.
- **Intelligent Distribution**: Distributes approved quantities across requests based on creation order and available inventory.
- **Quantity Allocation**: Handles over-approval scenarios by allocating excess quantities to the last request in sequence.
- **Error Handling**: Reports individual request failures while processing valid requests successfully.

```mermaid
sequenceDiagram
participant User as "User"
participant ApprovalModal as "Approval Modal"
participant ItemRequestService as "ItemRequestService"
participant StockMovementService as "StockMovementService"
participant Database as "Database"
Note over User : Over-approval Scenario
User->>ApprovalModal : Submit approval with quantity > requested
ApprovalModal->>ItemRequestService : approve(request, attributes)
ItemRequestService->>Database : Lock request for update
Database-->>ItemRequestService : Return locked request
ItemRequestService->>ItemRequestService : Validate over-approval scenario
ItemRequestService->>StockMovementService : transferMany(items)
StockMovementService->>Database : Validate inventory availability
Database-->>StockMovementService : Confirm stock availability
StockMovementService->>Database : Process inventory transfer
Database-->>StockMovementService : Confirm transfer completion
StockMovementService-->>ItemRequestService : Transfer result
ItemRequestService->>Database : Update request and line statuses
Database-->>ItemRequestService : Confirm status updates
ItemRequestService-->>ApprovalModal : Success with over-approval confirmation
ApprovalModal-->>User : Show success notification with details
```

**Diagram sources**
- [ItemRequestResource.php:274-329](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L274-L329)
- [ItemRequestService.php:22-182](file://app/Services/ItemRequestService.php#L22-L182)

**Section sources**
- [ItemRequestResource.php:274-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L274-L446)
- [ItemRequestService.php:22-254](file://app/Services/ItemRequestService.php#L22-L254)

#### EditItemRequest Page
- **Enhanced**: Custom edit page with approval and reject actions integrated into header.
- **Action Integration**: Provides quick access to approval and rejection workflows directly from the edit interface.
- **Status Display**: Shows current request status and approval metadata in read-only format.

#### ListItemRequests Page
- **Enhanced**: Infinite scroll list page with comprehensive filtering and bulk approval capabilities.
- **Navigation Badge**: Shows count of pending requests with warning color for immediate visibility.
- **Bulk Operations**: Supports bulk approval of multiple requests with intelligent quantity distribution.

**Section sources**
- [EditItemRequest.php:8-20](file://app/Filament/Resources/ItemRequests/Pages/EditItemRequest.php#L8-L20)
- [ListItemRequests.php:8-17](file://app/Filament/Resources/ItemRequests/Pages/ListItemRequests.php#L8-L17)

### Enhanced Stock Opname Management

#### ViewStockOpname Page
- **New**: Comprehensive stock opname view page with enhanced batch assignment capabilities.
- **Header Actions**: Set batch, post opname, cancel opname, and delete actions.
- **'Set Batch' Modal Dialog**: New modal dialog allowing users to assign production batches to draft stock opnames with searchable select dropdown and immediate feedback notifications.
- **Batch Assignment**: Ensures stock adjustment transactions are properly tracked against production batches.

```mermaid
sequenceDiagram
participant User as "User"
participant ViewStockOpname as "ViewStockOpname"
participant SetBatchModal as "Set Batch Modal"
participant StockOpnameService as "StockOpnameService"
User->>ViewStockOpname : Click "Atur batch" action
ViewStockOpname->>SetBatchModal : Open modal with production batch select
SetBatchModal->>SetBatchModal : Show searchable dropdown with available batches
User->>SetBatchModal : Select production batch
SetBatchModal->>StockOpnameService : updateBatch(opname, batchId)
StockOpnameService->>StockOpnameService : Validate draft status and batch selection
StockOpnameService-->>SetBatchModal : Success or validation error
SetBatchModal-->>User : Show immediate feedback notification
```

**Diagram sources**
- [ViewStockOpname.php:76-114](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L76-L114)
- [StockOpnameService.php:144-162](file://app/Services/StockOpnameService.php#L144-L162)

**Section sources**
- [ViewStockOpname.php:20-184](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L20-L184)

### Enhanced Warehouse Stock Management Pages

#### WarehouseStock Page
- Main entry point for per-warehouse stock viewing with navigation badge showing low stock count.
- Displays warehouse cards with stock statistics including total items, total quantity, low stock warnings, and out-of-stock alerts.
- Provides header action to view all stock across warehouses.
- Calculates warehouse metrics including active status, item counts, and stock levels.

```mermaid
flowchart TD
A["Open WarehouseStock"] --> B["Load warehouses with counts"]
B --> C{"Warehouses exist?"}
C --> |No| D["Show empty state with create link"]
C --> |Yes| E["Display warehouse cards"]
E --> F["Show stock status badges"]
F --> G["Navigate to detail or all stock"]
```

**Diagram sources**
- [WarehouseStock.php:15-89](file://app/Filament/Pages/WarehouseStock.php#L15-L89)
- [warehouse-stock.blade.php:1-110](file://resources/views/filament/pages/warehouse-stock.blade.php#L1-L110)

**Section sources**
- [WarehouseStock.php:15-89](file://app/Filament/Pages/WarehouseStock.php#L15-L89)
- [warehouse-stock.blade.php:1-110](file://resources/views/filament/pages/warehouse-stock.blade.php#L1-L110)

#### WarehouseStockDetail Page
- Detailed stock listing per warehouse with summary statistics and filtering capabilities.
- Shows summary cards for total items, total quantity, low stock count, and out-of-stock count.
- Provides table with stock status filtering, editing capabilities, and bulk transfer actions.
- Includes header actions for adding new stock and navigating back to warehouse selection.

```mermaid
sequenceDiagram
participant User as "User"
participant Detail as "WarehouseStockDetail"
participant Table as "Stock Table"
User->>Detail : Select warehouse
Detail->>Detail : mount(warehouse)
Detail-->>User : Render summary cards
Detail->>Table : Initialize with warehouse filter
Table-->>User : Display stock items with status
User->>Table : Apply filters/actions
```

**Diagram sources**
- [WarehouseStockDetail.php:19-149](file://app/Filament/Pages/WarehouseStockDetail.php#L19-L149)
- [warehouse-stock-detail.blade.php:1-51](file://resources/views/filament/pages/warehouse-stock-detail.blade.php#L1-L51)

**Section sources**
- [WarehouseStockDetail.php:19-149](file://app/Filament/Pages/WarehouseStockDetail.php#L19-L149)
- [warehouse-stock-detail.blade.php:1-51](file://resources/views/filament/pages/warehouse-stock-detail.blade.php#L1-L51)

#### InventoryBalanceSummary Page
- Comprehensive inventory overview across all warehouses with advanced filtering capabilities.
- Provides compact statistical summary showing registered items, total units, stocked items, and out-of-stock items.
- Features multi-warehouse filtering that affects both table display and summary calculations.
- Includes navigation to detailed per-warehouse stock view.

```mermaid
flowchart TD
A["Open InventoryBalanceSummary"] --> B["Calculate stock statistics"]
B --> C["Initialize table with warehouse filter"]
C --> D["Apply additional filters (type, category, brand)"]
D --> E["Display aggregated stock data"]
E --> F["Navigate to per-warehouse details"]
```

**Diagram sources**
- [InventoryBalanceSummary.php:22-243](file://app/Filament/Pages/InventoryBalanceSummary.php#L22-L243)
- [inventory-balance-summary.blade.php:1-39](file://resources/views/filament/pages/inventory-balance-summary.blade.php#L1-L39)

**Section sources**
- [InventoryBalanceSummary.php:22-243](file://app/Filament/Pages/InventoryBalanceSummary.php#L22-L243)
- [inventory-balance-summary.blade.php:1-39](file://resources/views/filament/pages/inventory-balance-summary.blade.php#L1-L39)

#### StockCard Page
- Transaction history with running balance calculations and production batch tracking.
- Displays incoming/outgoing transactions with color-coded badges and formatted quantities.
- Shows running balance calculation using window functions for real-time stock tracking.
- Supports filtering by item, warehouse, and production batch.

```mermaid
flowchart TD
A["Open StockCard"] --> B["Load inventory movements"]
B --> C["Calculate running balance"]
C --> D["Format transaction types"]
D --> E["Apply filters (item, warehouse, batch)"]
E --> F["Display transaction history"]
```

**Diagram sources**
- [StockCard.php:17-128](file://app/Filament/Pages/StockCard.php#L17-L128)
- [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)

**Section sources**
- [StockCard.php:17-128](file://app/Filament/Pages/StockCard.php#L17-L128)
- [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)

### Custom Form Component: InfiniteSelect
- Extends the base infinite select to expose JavaScript-friendly methods for paginated options and search results.
- When paginated options are enabled, it returns structured option arrays with pagination metadata.

```mermaid
flowchart TD
Entry([Component Methods]) --> CheckPagination{"Has paginated options?"}
CheckPagination --> |No| Fallback["Call parent methods"]
CheckPagination --> |Yes| Paginate["Fetch paginated options"]
Paginate --> Transform["Transform options for JS"]
Transform --> Return(["Return options"])
Fallback --> Return
```

**Diagram sources**
- [InfiniteSelect.php:9-41](file://app/Filament/Forms/Components/InfiniteSelect.php#L9-L41)

**Section sources**
- [InfiniteSelect.php:9-41](file://app/Filament/Forms/Components/InfiniteSelect.php#L9-L41)

### Resource: Items
- Form sections: identity, variants, dimensions/weight, pricing, behavior toggles.
- Uses InfiniteSelect for parent item selection with paginated search and label resolution.
- Table columns include code, name, type, category, brand, division, unit, price, variant flag, active flag, and parent item.
- Filters by type, category, brand, division, variants, and active status.
- Record actions include composition link to BOM builder, edit, delete.
- Toolbar supports bulk export and delete.
- Infinite list with per-page size.

```mermaid
flowchart TD
A["Open Items List"] --> B["Load columns & filters"]
B --> C{"Filter applied?"}
C --> |Yes| D["Apply query filters"]
C --> |No| E["Default sort"]
D --> F["Render rows"]
E --> F
F --> G["Record actions: Composition/Edit/Delete"]
G --> H["Toolbar: Export/Delete"]
```

**Diagram sources**
- [ItemResource.php:55-278](file://app/Filament/Resources/Items/ItemResource.php#L55-L278)

**Section sources**
- [ItemResource.php:55-278](file://app/Filament/Resources/Items/ItemResource.php#L55-L278)

### Resource: Production Batches
- Form fields: batch code, status (disabled, changed via actions), material/output warehouses, start/finish dates, notes.
- Table shows batch code, status badge with color mapping, planned quantity sum, warehouses, dates.
- Filters by status and material warehouse.
- Actions: view, edit, delete; bulk delete.
- Infinite list sorted by created date descending.

```mermaid
flowchart TD
Start([List Batches]) --> Query["Modify query with planned_quantity sum"]
Query --> Columns["Render columns & badges"]
Columns --> Filters["Apply filters"]
Filters --> Actions["View/Edit/Delete actions"]
Actions --> End([Done])
```

**Diagram sources**
- [ProductionBatchResource.php:70-174](file://app/Filament/Resources/ProductionBatches/ProductionBatchResource.php#L70-L174)

**Section sources**
- [ProductionBatchResource.php:33-196](file://app/Filament/Resources/ProductionBatches/ProductionBatchResource.php#L33-L196)

### Resource: Warehouses
- Simple CRUD with code, name, address, active toggle.
- Table includes balance count and active flag.
- Filters by active status.
- Infinite list sorted by code.

**Section sources**
- [WarehouseResource.php:44-130](file://app/Filament/Resources/Warehouses/WarehouseResource.php#L44-L130)

### Resource: Stock Opnames
- Form selects active warehouse and allows notes.
- Table aggregates line counts for progress and differences, displays status badge, creator, timestamps.
- Filters by status, warehouse, and date range.
- View action available; delete only for drafts.
- Infinite list with empty state messaging.

```mermaid
flowchart TD
A["Open Stock Opnames"] --> B["Query with line counts"]
B --> C["Columns: code, warehouse, status, progress, differences"]
C --> D["Filters: status, warehouse, date range"]
D --> E["Actions: View/Delete (draft only)"]
E --> F["Infinite list"]
```

**Diagram sources**
- [StockOpnameResource.php:64-177](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L64-L177)

**Section sources**
- [StockOpnameResource.php:27-205](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L27-L205)

### Resource: Inventory Balances
- Form selects warehouse and uses InfiniteSelect for items with uniqueness rule per warehouse.
- Fields for on-hand quantity, minimum quantity, last counted timestamp.
- Table shows stock status badge (out/low/ok), sortable numeric fields, last counted date.
- Filters by warehouse and computed stock status.
- Bulk transfer action validates inputs, prevents same-origin destination, enforces transactional updates via service, and shows notifications.

```mermaid
sequenceDiagram
participant User as "User"
participant IB as "InventoryBalanceResource"
participant Service as "StockMovementService"
User->>IB : Select records -> Transfer
IB->>IB : Validate quantities & destination
IB->>Service : transferMany(items grouped by origin)
Service-->>IB : Transaction result
IB-->>User : Success notification with count
```

**Diagram sources**
- [InventoryBalanceResource.php:231-419](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L231-L419)

**Section sources**
- [InventoryBalanceResource.php:76-445](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L76-L445)

### Specialized Page: BOM Builder
- Purpose: build and manage bill-of-materials compositions for stockable, non-variant items.
- Features:
  - Parent item picker using InfiniteSelect with live loading of composition.
  - Tree view and shopping list tabs.
  - Add/remove/move components with cycle detection and duplicate prevention.
  - Template application from existing compositions.
  - CSV export with BOM details and shopping list.
  - Validation and transactional persistence of dirty groups.

```mermaid
flowchart TD
M["Mount(item?)"] --> LoadComp["Load composition for parent_item_id"]
LoadComp --> UI["Render tree/shopping tabs"]
UI --> Edit["Edit quantities/notes/toggle active"]
Edit --> Validate["Validate no cycles/duplicates"]
Validate --> Save["Persist dirty groups in transaction"]
Save --> Notify["Notify success"]
UI --> Export["Export CSV"]
```

**Diagram sources**
- [BomBuilder.php:107-118](file://app/Filament/Pages/BomBuilder.php#L107-L118)
- [BomBuilder.php:214-264](file://app/Filament/Pages/BomBuilder.php#L214-L264)
- [BomBuilder.php:291-332](file://app/Filament/Pages/BomBuilder.php#L291-L332)
- [BomBuilder.php:614-670](file://app/Filament/Pages/BomBuilder.php#L614-L670)

**Section sources**
- [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42)
- [BomBuilder.php:107-118](file://app/Filament/Pages/BomBuilder.php#L107-L118)
- [BomBuilder.php:214-264](file://app/Filament/Pages/BomBuilder.php#L214-L264)
- [BomBuilder.php:291-332](file://app/Filament/Pages/BomBuilder.php#L291-L332)
- [BomBuilder.php:614-670](file://app/Filament/Pages/BomBuilder.php#L614-L670)

### Relation Managers
- Item Components:
  - Uses InfiniteSelect for component items with uniqueness per parent and cycle detection.
  - Table shows component code/name, quantity per unit, note, active flag.
- Stock Opname Lines:
  - Inline editable physical count with system quantity reference.
  - Actions to fill from system, clear counts, add items, import/export CSV.
  - Filters by count status.

```mermaid
flowchart TD
RM["Relation Manager"] --> Table["Table with inline editing"]
Table --> Actions["Header actions: fill/clear/add/import/export"]
Actions --> Update["Update lines or import/export data"]
Update --> Notify["Notification feedback"]
```

**Diagram sources**
- [ItemComponentsRelationManager.php:29-123](file://app/Filament/Resources/Items/RelationManagers/ItemComponentsRelationManager.php#L29-L123)
- [LinesRelationManager.php:33-222](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php#L33-L222)

**Section sources**
- [ItemComponentsRelationManager.php:23-125](file://app/Filament/Resources/Items/RelationManagers/ItemComponentsRelationManager.php#L23-L125)
- [LinesRelationManager.php:27-229](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php#L27-L229)

### Streamlined Dashboard Widgets
- **DashboardStatsOverview**:
  - Comprehensive statistics dashboard showing key business metrics including total items, daily transactions, running production batches, and pending item requests.
  - Each statistic includes appropriate icons, colors, descriptions, and direct navigation links to relevant resources.
  - Optimized for quick loading with efficient database queries.
- **OutOfStockItemsTable**:
  - Displays items with zero or below minimum stock levels.
  - Shows item code, name, warehouse, stock quantity, minimum quantity, and stock status.
  - Limited to 8 items for quick overview.
  - Links to full inventory balance list.
- **RecentMovementsTable**:
  - Shows recent inventory transactions with timestamps, types, and quantities.
  - Color-codes incoming/outgoing transactions.
  - Includes production batch information when available.
  - Limited to 8 recent transactions for quick overview.

```mermaid
sequenceDiagram
participant Widget as "Widget"
participant Database as "Database"
Widget->>Database : Query statistics/recent movements/out-of-stock items
Database-->>Widget : Return filtered data
Widget-->>User : Render table with limited results
```

**Diagram sources**
- [DashboardStatsOverview.php:23-46](file://app/Filament/Widgets/DashboardStatsOverview.php#L23-L46)
- [OutOfStockItemsTable.php:19-62](file://app/Filament/Widgets/OutOfStockItemsTable.php#L19-L62)
- [RecentMovementsTable.php:19-77](file://app/Filament/Widgets/RecentMovementsTable.php#L19-L77)

**Section sources**
- [DashboardStatsOverview.php:16-47](file://app/Filament/Widgets/DashboardStatsOverview.php#L16-L47)
- [OutOfStockItemsTable.php:13-64](file://app/Filament/Widgets/OutOfStockItemsTable.php#L13-L64)
- [RecentMovementsTable.php:13-79](file://app/Filament/Widgets/RecentMovementsTable.php#L13-L79)

## Dependency Analysis
- Provider depends on:
  - Auth Login page, Dashboard page, multiple widgets including DashboardStatsOverview, navigation groups, render hooks, and middleware.
  - **Updated Branding Dependencies**: Brand logo partials, auth brand panel partials, and auth lockup partials for modern branding.
- Resources depend on:
  - Models, services (e.g., StockMovementService), custom components (InfiniteSelect), and related relation managers.
- **Enhanced external barang integration depends on**:
  - ExternalBarangApiService for API communication and status options.
  - ExternalBarangSyncService for batch synchronization operations.
  - ExternalItemMapping and ExternalSyncedBarang models for data persistence.
  - ProductionBatch and Warehouse models for synchronization context.
- **Comprehensive delivery management depends on**:
  - DeliveryService for transactional operations and business logic.
  - StockMovementService for inventory movement recording.
  - DeliveryPdfController for PDF generation.
  - Delivery, DeliveryLine models for data structure.
  - Warehouse and Item models for relationship management.
- **Enhanced item request approval depends on**:
  - ItemRequestService for sophisticated approval workflows with over-approval support.
  - StockMovementService for inventory validation and transfer operations.
  - ItemRequest and ItemRequestLine models for data structure.
  - ItemRequestSetting model for warehouse configuration.
  - InventoryBalance model for real-time stock availability checking.
- **Enhanced warehouse pages depend on**:
  - InventoryBalance models and resources for stock data access.
  - Warehouse models for location-based filtering.
  - InventoryMovement models for stock card functionality.
- Widgets depend on:
  - Models for data retrieval.
- Pages depend on:
  - Models and services; BOM Builder integrates with Item and ItemComponent models.

```mermaid
graph LR
Provider["AdminPanelProvider"] --> Widgets["Essential Widgets<br/>DashboardStatsOverview, OutOfStockItemsTable, RecentMovementsTable"]
Provider --> Pages["Pages"]
Provider --> Resources["Resources"]
Provider --> DeliveryRoutes["Delivery PDF Routes"]
Provider --> Branding["Branding Assets<br/>Logos, Favicon, Partials"]
Pages --> ExternalBarang["Enhanced External Barang Integration"]
ExternalBarang --> ApiServices["ExternalBarangApiService, ExternalBarangSyncService"]
ExternalBarang --> ExternalModels["ExternalItemMapping, ExternalSyncedBarang"]
Pages --> DeliveryManagement["Comprehensive Delivery Management"]
DeliveryManagement --> DeliveryService["DeliveryService"]
DeliveryManagement --> ItemRequestApproval["Enhanced Item Request Approval"]
ItemRequestApproval --> ItemRequestService["ItemRequestService"]
ItemRequestService --> StockMovementService["StockMovementService"]
DeliveryManagement --> DeliveryModels["Delivery, DeliveryLine Models"]
DeliveryManagement --> PdfGeneration["DeliveryPdfController"]
Pages --> WarehousePages["Enhanced Warehouse Stock Pages"]
WarehousePages --> InventoryModels["Inventory Models"]
WarehousePages --> WarehouseModels["Warehouse Models"]
Resources --> Models["Models"]
Resources --> Services["Services"]
Resources --> Components["Custom Components"]
Widgets --> Models
Pages --> Models
Pages --> Services
Branding --> BrandAssets["SVG Logos<br/>Light/Dark Variants"]
```

**Diagram sources**
- [AdminPanelProvider.php:31-110](file://app/Providers/Filament/AdminPanelProvider.php#L31-L110)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)
- [auth-lockup.blade.php:1-17](file://resources/views/filament/partials/auth-lockup.blade.php#L1-L17)
- [DaftarBarangEksternal.php:34-464](file://app/Filament/Pages/DaftarBarangEksternal.php#L34-L464)
- [DashboardStatsOverview.php:16-47](file://app/Filament/Widgets/DashboardStatsOverview.php#L16-L47)
- [DeliveryResource.php:30-225](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L225)
- [DeliveryService.php:15-192](file://app/Services/DeliveryService.php#L15-L192)
- [DeliveryPdfController.php:9-22](file://app/Http/Controllers/DeliveryPdfController.php#L9-L22)
- [ItemRequestResource.php:46-831](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L46-L831)
- [ItemRequestService.php:22-254](file://app/Services/ItemRequestService.php#L22-L254)
- [WarehouseStock.php:15-89](file://app/Filament/Pages/WarehouseStock.php#L15-L89)
- [WarehouseStockDetail.php:19-149](file://app/Filament/Pages/WarehouseStockDetail.php#L19-L149)
- [InventoryBalanceSummary.php:22-243](file://app/Filament/Pages/InventoryBalanceSummary.php#L22-L243)
- [StockCard.php:17-128](file://app/Filament/Pages/StockCard.php#L17-L128)
- [InventoryBalanceResource.php:385-401](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L385-L401)
- [OutOfStockItemsTable.php:19-62](file://app/Filament/Widgets/OutOfStockItemsTable.php#L19-L62)
- [RecentMovementsTable.php:19-77](file://app/Filament/Widgets/RecentMovementsTable.php#L19-L77)
- [BomBuilder.php:214-264](file://app/Filament/Pages/BomBuilder.php#L214-L264)

**Section sources**
- [AdminPanelProvider.php:31-110](file://app/Providers/Filament/AdminPanelProvider.php#L31-L110)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)
- [auth-lockup.blade.php:1-17](file://resources/views/filament/partials/auth-lockup.blade.php#L1-L17)
- [DaftarBarangEksternal.php:34-464](file://app/Filament/Pages/DaftarBarangEksternal.php#L34-L464)
- [DashboardStatsOverview.php:16-47](file://app/Filament/Widgets/DashboardStatsOverview.php#L16-L47)
- [DeliveryResource.php:30-225](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L225)
- [DeliveryService.php:15-192](file://app/Services/DeliveryService.php#L15-L192)
- [DeliveryPdfController.php:9-22](file://app/Http/Controllers/DeliveryPdfController.php#L9-L22)
- [ItemRequestResource.php:46-831](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L46-L831)
- [ItemRequestService.php:22-254](file://app/Services/ItemRequestService.php#L22-L254)
- [InventoryBalanceResource.php:385-401](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L385-L401)
- [OutOfStockItemsTable.php:19-62](file://app/Filament/Widgets/OutOfStockItemsTable.php#L19-L62)
- [RecentMovementsTable.php:19-77](file://app/Filament/Widgets/RecentMovementsTable.php#L19-L77)
- [BomBuilder.php:214-264](file://app/Filament/Pages/BomBuilder.php#L214-L264)

## Performance Considerations
- Use InfiniteSelect for large option sets to avoid heavy client-side payloads.
- Enable infinite lists on tables to improve responsiveness with large datasets.
- Aggregate data in queries (e.g., withSum/withCount) to reduce N+1 issues.
- **Enhanced widgets optimize performance through**:
  - Efficient database queries with proper indexing and minimal joins.
  - DashboardStatsOverview uses optimized counting queries for key metrics.
  - No polling intervals on essential widgets to reduce server load.
- Bulk operations should group by origin and use transactions to minimize DB round-trips.
- **Enhanced warehouse pages optimize performance through**:
  - Efficient warehouse counting with eager loading of balance statistics.
  - Database-level aggregation for stock summaries using SQL window functions.
  - Pagination on large stock lists to prevent memory overload.
  - Filtered queries that scope data to specific warehouses when needed.
- **External barang integration optimization**:
  - Grouped data processing reduces redundant API calls.
  - Efficient lookup structures for mapping and synced counts.
  - Batch synchronization operations use transactional updates.
- **Delivery management optimization**:
  - DeliveryService uses database locking for concurrent access safety.
  - Efficient stock validation with targeted queries per item.
  - PDF generation loads only necessary relationships to minimize memory usage.
  - Relation managers use eager loading for optimal performance.
- **'Set Batch' modal optimization**:
  - Searchable select dropdowns use efficient batch querying with status filtering.
  - Immediate feedback notifications reduce unnecessary server requests.
  - Batch validation occurs server-side to ensure data integrity.
- **Enhanced item request approval optimization**:
  - Database locking with `lockForUpdate()` ensures concurrent access safety during approval processing.
  - Efficient inventory validation with targeted queries per item during transfer operations.
  - Bulk approval operations use intelligent grouping and distribution algorithms to minimize database operations.
  - Real-time stock availability checking uses optimized queries with proper indexing.
  - Transactional processing ensures data consistency while minimizing lock contention.
- **Branding optimization**:
  - SVG logos provide scalable graphics with minimal bandwidth usage.
  - Asset caching for brand images and favicons improves load times.
  - Conditional logo loading based on theme reduces unnecessary resource loading.

## Troubleshooting Guide
- InfiniteSelect not loading options:
  - Ensure getPaginatedOptionsUsing returns correct structure with options and hasMore.
  - Verify search filters and ordering do not exclude expected records.
- Bulk transfer fails:
  - Check validation messages for exceeding available stock or invalid destination.
  - Confirm destination warehouse differs from all origins.
- Cycle detection errors:
  - Avoid setting an item as its own component or creating nested loops.
- Draft-only actions missing:
  - Ensure record status is draft where required (e.g., deleting stock opname lines).
- **Enhanced external barang integration troubleshooting**:
  - Filter form not working: Check date format validation and status filter options from API service.
  - Batch synchronization fails: Verify production batch exists, warehouse is valid, and external batch code is correct.
  - Variant mapping not saving: Ensure external_variant_id is unique and item_id points to valid RSV item.
  - Preview not showing data: Check if external_batch_code and external_status are properly set before calling preview.
  - Status options empty: Verify ExternalBarangApiService::getStatusOptions() returns valid data.
- **Enhanced warehouse pages troubleshooting**:
  - Warehouse cards not displaying: Check if warehouses exist and have proper balance data.
  - Low stock badge not updating: Verify InventoryBalance::lowStock() scope is working correctly.
  - Stock card running balance incorrect: Ensure inventory movements are properly ordered by occurred_at and id.
  - Inventory summary filters not working: Check warehouse filter state parsing in getSelectedWarehouseIds().
  - Authentication issues: Verify custom login page is properly configured and branding partials are accessible.
- **Dashboard troubleshooting**:
  - Statistics not displaying: Check DashboardStatsOverview widget registration in AdminPanelProvider and ensure widgets are properly discovered.
  - Single column layout issues: Verify Dashboard.php getColumns() method returns correct value.
  - Navigation item not appearing: Check AdminPanelProvider navigationItems configuration.
- **Delivery management troubleshooting**:
  - Delivery creation fails: Check warehouse_id validity and required field validation.
  - Shipping operation fails: Verify delivery is in draft status and has at least one line item.
  - Stock validation errors: Check if sufficient stock exists in the source warehouse for requested quantities.
  - PDF generation fails: Ensure delivery is in shipped status and all relationships are properly loaded.
  - Line item selection issues: Verify items have available stock in the selected warehouse and are not already added to the delivery.
  - Cancellation errors: Check if delivery can be cancelled (draft or shipped status) and handle stock reversal for shipped deliveries.
  - Route not found: Verify delivery PDF route is properly registered in AdminPanelProvider.
- **'Set Batch' modal troubleshooting**:
  - Modal not appearing: Check if record is in draft status and action visibility conditions are met.
  - Searchable dropdown not working: Verify ProductionBatch::selectableOptions() returns valid data and searchable property is set.
  - Batch assignment fails: Check validation exceptions and ensure batch ID is valid and not cancelled.
  - Feedback notifications not showing: Verify Notification::make() is called properly and persistent property is set for error cases.
  - Batch not updating: Check service layer updateBatch method and database transaction rollback scenarios.
- **Enhanced item request approval troubleshooting**:
  - Approval modal not appearing: Check if request is in pending status and settings are properly configured.
  - Over-approval validation failing: Verify inventory availability exceeds requested amount and warehouse configuration is correct.
  - Bulk approval quantity distribution issues: Check request creation order and ensure proper sequencing for quantity allocation.
  - Inventory transfer failures: Verify stock availability in source warehouse and destination warehouse configuration.
  - Navigation badge not updating: Check pending request count query and ensure proper status filtering.
  - Partial approval status not reflecting: Verify resolveStatus logic and check line-level approval statuses.
  - Rejection notes not saving: Check validation rules and textarea field configuration in approval schema.
  - Settings configuration errors: Verify warehouse_id and destination_warehouse_id are properly set in ItemRequestSetting.
- **Branding troubleshooting**:
  - Logo not displaying: Verify SVG files exist in public/images/brand directory and asset paths are correct.
  - Favicon not showing: Check asset('images/brand/favicon.svg') path and ensure file exists.
  - Brand name not updating: Verify brandName('RSV Core System') configuration in AdminPanelProvider.
  - Auth branding issues: Check partial views for proper asset references and CSS classes.
  - Dark/light theme logo switching: Verify CSS classes rsv-brand-on-light and rsv-brand-on-dark are properly applied.

**Section sources**
- [InfiniteSelect.php:16-41](file://app/Filament/Forms/Components/InfiniteSelect.php#L16-L41)
- [InventoryBalanceResource.php:330-419](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L330-L419)
- [ItemComponentsRelationManager.php:66-74](file://app/Filament/Resources/Items/RelationManagers/ItemComponentsRelationManager.php#L66-L74)
- [StockOpnameResource.php:168-173](file://app/Filament/Resources/StockOpnames/RelationManagers/LinesRelationManager.php#L168-L173)
- [DaftarBarangEksternal.php:261-426](file://app/Filament/Pages/DaftarBarangEksternal.php#L261-L426)
- [WarehouseStock.php:31-46](file://app/Filament/Pages/WarehouseStock.php#L31-L46)
- [StockCard.php:46-52](file://app/Filament/Pages/StockCard.php#L46-L52)
- [InventoryBalanceSummary.php:206-214](file://app/Filament/Pages/InventoryBalanceSummary.php#L206-L214)
- [AdminPanelProvider.php:82-107](file://app/Providers/Filament/AdminPanelProvider.php#L82-L107)
- [Dashboard.php:11-14](file://app/Filament/Pages/Dashboard.php#L11-L14)
- [AdminPanelProvider.php:61-66](file://app/Providers/Filament/AdminPanelProvider.php#L61-L66)
- [DeliveryService.php:127-145](file://app/Services/DeliveryService.php#L127-L145)
- [DeliveryPdfController.php:11-22](file://app/Http/Controllers/DeliveryPdfController.php#L11-L22)
- [LinesRelationManager.php:76-114](file://app/Filament/Resources/Deliveries/RelationManagers/LinesRelationManager.php#L76-L114)
- [ViewDelivery.php:107-145](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L107-L145)
- [ViewStockOpname.php:76-114](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L76-L114)
- [StockOpnameService.php:144-162](file://app/Services/StockOpnameService.php#L144-L162)
- [ItemRequestResource.php:274-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L274-L446)
- [ItemRequestService.php:22-254](file://app/Services/ItemRequestService.php#L22-L254)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)
- [auth-lockup.blade.php:1-17](file://resources/views/filament/partials/auth-lockup.blade.php#L1-L17)

## Conclusion
The enhanced Filament admin panel provides a robust foundation for managing inventory, production, master data, and comprehensive delivery operations. With the comprehensive dashboard featuring DashboardStatsOverview, advanced external barang integration through DaftarBarangEksternal, enhanced warehouse stock management pages, authentication system with modern branding, optimized navigation, complete delivery management system with professional PDF generation, and sophisticated item request approval system with over-approval support, the system now offers superior visibility and control over all business operations. The new delivery management system provides complete workflow support from draft creation through shipping and cancellation, with real-time stock validation and professional document generation. The enhanced item request approval system supports over-approval scenarios with proper inventory validation during transfer processes, sophisticated bulk approval with intelligent quantity distribution, and comprehensive status tracking. The complete branding overhaul from 'RSV Helmet' to 'RSV Core System' includes custom SVG logos, favicon integration, and professional authentication interfaces that enhance the overall user experience. Following the patterns outlined here will help you extend the system consistently and maintain performance and usability across all modules.

## Appendices

### Styling Customization and Responsive Design
- Theme entry point:
  - Vite theme file imports base Filament theme and defines custom styles for sidebar, topbar, auth pages, and responsive breakpoints.
  - **Updated Branding Styles**: Enhanced CSS for RSV Core System branding with proper logo variants and responsive design.
- Sidebar:
  - Dark gradient background, active item highlight with accent color, typography adjustments.
  - **Updated Logo Support**: Enhanced CSS for brand logo display with light/dark variants and proper sizing.
- Topbar:
  - Glassmorphism effect, hover states, user menu styling.
- Auth pages:
  - Split layout on desktop with branded left panel and centered card on right.
  - **Updated Branding**: Modern lockup mark, headings, input/button styling, and feature list with SVG logos.
- Responsive considerations:
  - Grid layout for auth pages at min-width 1024px.
  - Adaptive padding and font sizes using clamp and media queries.

```mermaid
flowchart TD
CSS["admin/theme.css"] --> Sidebar["Sidebar styles"]
CSS --> Topbar["Topbar styles"]
CSS --> Auth["Auth page styles"]
CSS --> Branding["Branding styles"]
Branding --> Logo["Logo variants<br/>light/dark"]
Branding --> Favicon["Favicon support"]
Auth --> Desktop["Desktop split layout"]
Auth --> Mobile["Mobile stacked layout"]
```

**Diagram sources**
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)

**Section sources**
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)

### Guidelines for Adding New Resources
- Create a Resource class under Filament/Resources/{Domain}/{Entity}Resource.php.
- Define model, navigation group/icon/label, and optional navigation badge.
- Implement form(Schema) with Sections and components.
- Implement table(Table) with columns, filters, actions, and infinite list settings.
- Register relation managers if needed.
- Map custom pages via getPages() if overriding default routes.
- Use InfiniteSelect for large dropdowns and ensure pagination metadata is returned.
- Apply filters using SelectFilter/TernaryFilter/Filter with custom query closures.
- Integrate services for complex business logic within actions.
- **For new warehouse-style pages**:
  - Follow the pattern established by WarehouseStock and WarehouseStockDetail.
  - Implement navigation badges for important metrics like low stock counts.
  - Provide summary statistics with appropriate formatting and localization.
  - Include proper filtering capabilities that affect both display and calculations.
  - Ensure proper routing and URL structures for nested navigation.
- **For authentication customization**:
  - Extend the custom login page for additional branding requirements.
  - Configure render hooks for consistent branding across all auth pages.
  - Test middleware stack to ensure proper security and session handling.
  - **Updated Branding**: Use SVG logos instead of text-based branding and implement light/dark variants.
- **For dashboard customization**:
  - Keep dashboard simple with essential widgets only.
  - Use single-column layout for better mobile responsiveness.
  - Limit widget data to essential information for quick loading.
  - Consider adding navigation items for quick access to key features.
- **For external integration pages**:
  - Follow the pattern established by DaftarBarangEksternal for API integration.
  - Implement comprehensive form interfaces with proper validation.
  - Provide real-time previews and batch operation capabilities.
  - Handle API errors gracefully with user-friendly notifications.
  - Use InfiniteSelect for large option sets in mapping operations.
- **For delivery-style resources**:
  - Follow the pattern established by DeliveryResource with comprehensive form, table, and relation managers.
  - Implement proper status management with appropriate actions for each state.
  - Use service layer for transactional operations and business logic.
  - Integrate PDF generation for professional document output.
  - Implement proper stock validation and inventory movement tracking.
  - Provide relation managers for line items and related movements.
- **For batch assignment functionality**:
  - Implement 'Set Batch' modal dialogs following the pattern in ViewDelivery and ViewStockOpname.
  - Use searchable select dropdowns with ProductionBatch::selectableOptions() for efficient batch selection.
  - Provide immediate feedback notifications for success and error cases.
  - Implement service layer methods for batch assignment with proper validation.
  - Ensure batch assignment is restricted to draft records for data integrity.
- **For enhanced approval workflows**:
  - Follow the pattern established by ItemRequestResource with sophisticated approval schemas.
  - Implement over-approval support allowing approved quantities to exceed requested amounts.
  - Integrate real-time inventory validation during transfer processes.
  - Provide bulk approval functionality with intelligent quantity distribution.
  - Implement comprehensive status tracking with partial approval support.
  - Use database locking and transactions for concurrent access safety.
  - Provide navigation badges showing pending approval counts for better visibility.
- **For branding customization**:
  - Update brandName in AdminPanelProvider to reflect new company name.
  - Implement custom brandLogo with SVG assets for optimal scaling.
  - Set brandLogoHeight for consistent logo sizing across the interface.
  - Integrate favicon using asset() helper for proper caching.
  - Update partial views (brand-logo, auth-brand-panel, auth-lockup) with new branding assets.
  - Ensure CSS supports light/dark theme variants for logos.
  - Test branding across all authentication flows and panel contexts.

**Section sources**
- [ItemResource.php:37-298](file://app/Filament/Resources/Items/ItemResource.php#L37-L298)
- [ProductionBatchResource.php:33-196](file://app/Filament/Resources/ProductionBatches/ProductionBatchResource.php#L33-L196)
- [WarehouseResource.php:26-130](file://app/Filament/Resources/Warehouses/WarehouseResource.php#L26-L130)
- [StockOpnameResource.php:27-205](file://app/Filament/Resources/StockOpnames/StockOpnameResource.php#L27-L205)
- [InventoryBalanceResource.php:43-445](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L43-L445)
- [DeliveryResource.php:30-225](file://app/Filament/Resources/Deliveries/DeliveryResource.php#L30-L225)
- [ItemRequestResource.php:46-831](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L46-L831)
- [DaftarBarangEksternal.php:34-464](file://app/Filament/Pages/DaftarBarangEksternal.php#L34-L464)
- [WarehouseStock.php:15-89](file://app/Filament/Pages/WarehouseStock.php#L15-L89)
- [WarehouseStockDetail.php:19-149](file://app/Filament/Pages/WarehouseStockDetail.php#L19-L149)
- [InventoryBalanceSummary.php:22-243](file://app/Filament/Pages/InventoryBalanceSummary.php#L22-L243)
- [StockCard.php:17-128](file://app/Filament/Pages/StockCard.php#L17-L128)
- [AdminPanelProvider.php:82-107](file://app/Providers/Filament/AdminPanelProvider.php#L82-L107)
- [Dashboard.php:7-15](file://app/Filament/Pages/Dashboard.php#L7-L15)
- [AdminPanelProvider.php:61-66](file://app/Providers/Filament/AdminPanelProvider.php#L61-L66)
- [ViewDelivery.php:107-145](file://app/Filament/Resources/Deliveries/Pages/ViewDelivery.php#L107-L145)
- [ViewStockOpname.php:76-114](file://app/Filament/Resources/StockOpnames/Pages/ViewStockOpname.php#L76-L114)
- [ProductionBatch.php:71-115](file://app/Models/ProductionBatch.php#L71-L115)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)
- [auth-lockup.blade.php:1-17](file://resources/views/filament/partials/auth-lockup.blade.php#L1-L17)