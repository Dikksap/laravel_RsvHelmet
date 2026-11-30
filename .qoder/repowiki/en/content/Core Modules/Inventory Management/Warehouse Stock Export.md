# Warehouse Stock Export

<cite>
**Referenced Files in This Document**
- [WarehouseStockExporter.php](file://app/Filament/Exports/WarehouseStockExporter.php)
- [WarehouseStock.php](file://app/Filament/Pages/WarehouseStock.php)
- [WarehouseStockDetail.php](file://app/Filament/Pages/WarehouseStockDetail.php)
- [InventoryBalanceResource.php](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php)
- [InventoryBalance.php](file://app/Models/InventoryBalance.php)
- [warehouse-stock.blade.php](file://resources/views/filament/pages/warehouse-stock.blade.php)
- [warehouse-stock-detail.blade.php](file://resources/views/filament/pages/warehouse-stock-detail.blade.php)
- [WarehouseStockPageTest.php](file://tests/Feature/WarehouseStockPageTest.php)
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
This document explains the warehouse stock export feature in the application. The feature lets users view inventory balances per warehouse and export those balances to Excel. It is implemented using Filament pages, a custom exporter, and shared model logic for stock status calculation.

The main user flow is:
- Open the warehouse selection page.
- Choose a warehouse.
- View the filtered list of items and their stock levels.
- Export the current warehouse’s stock data to an Excel file.

## Project Structure
The warehouse stock export functionality spans several layers:

- **Filament Pages**: Provide the user interface for selecting warehouses and viewing detailed stock lists.
- **Exporter**: Defines how inventory balance records are transformed into exported rows.
- **Model**: Holds inventory balance data and calculates stock status.
- **Resource**: Provides shared table columns, filters, and bulk actions used by both the resource and detail page.
- **Blade Views**: Render warehouse cards and summary metrics.
- **Tests**: Validate that the export action dispatches the correct exporter with the correct query scope.

```mermaid
graph TB
User["User"] --> PageSelect["WarehouseStock Page"]
PageSelect --> PageDetail["WarehouseStockDetail Page"]
PageDetail --> Table["Inventory Balance Table"]
Table --> ExportAction["Export Action"]
ExportAction --> Exporter["WarehouseStockExporter"]
Exporter --> Model["InventoryBalance Model"]
PageDetail --> Resource["InventoryBalanceResource"]
Model --> Relations["Item, Division, Category"]
```

**Diagram sources**
- [WarehouseStock.php:15-88](file://app/Filament/Pages/WarehouseStock.php#L15-L88)
- [WarehouseStockDetail.php:25-183](file://app/Filament/Pages/WarehouseStockDetail.php#L25-L183)
- [WarehouseStockExporter.php:11-84](file://app/Filament/Exports/WarehouseStockExporter.php#L11-L84)
- [InventoryBalance.php:20-69](file://app/Models/InventoryBalance.php#L20-L69)
- [InventoryBalanceResource.php:66-102](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L66-L102)

**Section sources**
- [WarehouseStock.php:15-88](file://app/Filament/Pages/WarehouseStock.php#L15-L88)
- [WarehouseStockDetail.php:25-183](file://app/Filament/Pages/WarehouseStockDetail.php#L25-L183)
- [WarehouseStockExporter.php:11-84](file://app/Filament/Exports/WarehouseStockExporter.php#L11-L84)
- [InventoryBalance.php:20-69](file://app/Models/InventoryBalance.php#L20-L69)
- [InventoryBalanceResource.php:66-102](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L66-L102)

## Core Components
The core components are:

| Component | Responsibility | Key Behavior |
|---|---|---|
| `WarehouseStock` | Warehouse selection page | Lists warehouses with item counts, total quantity, low stock, and out-of-stock badges. |
| `WarehouseStockDetail` | Per-warehouse stock list | Shows summary metrics, a paginated table, filters, record actions, bulk transfer, and Excel export. |
| `WarehouseStockExporter` | Data export definition | Maps inventory balance fields to export columns, formats quantities and dates, and sets synchronous job execution. |
| `InventoryBalance` | Inventory balance model | Stores warehouse-item stock data, casts numeric values, computes stock status, and provides a low-stock scope. |
| `InventoryBalanceResource` | Shared resource configuration | Reuses stock status column and filter, and defines forms, tables, and bulk transfer logic. |
| Blade views | UI rendering | Renders warehouse cards and summary metric cards. |

**Section sources**
- [WarehouseStock.php:15-88](file://app/Filament/Pages/WarehouseStock.php#L15-L88)
- [WarehouseStockDetail.php:25-183](file://app/Filament/Pages/WarehouseStockDetail.php#L25-L183)
- [WarehouseStockExporter.php:11-84](file://app/Filament/Exports/WarehouseStockExporter.php#L11-L84)
- [InventoryBalance.php:20-69](file://app/Models/InventoryBalance.php#L20-L69)
- [InventoryBalanceResource.php:66-102](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L66-L102)
- [warehouse-stock.blade.php:1-110](file://resources/views/filament/pages/warehouse-stock.blade.php#L1-L110)
- [warehouse-stock-detail.blade.php:1-51](file://resources/views/filament/pages/warehouse-stock-detail.blade.php#L1-L51)

## Architecture Overview
The export architecture follows a clear separation between presentation, business logic, and data mapping:

- The **detail page** builds a query scoped to the selected warehouse.
- The **export action** uses the same query scope when exporting.
- The **exporter** defines columns and formatting rules.
- The **model** provides computed stock status and numeric casting.
- The **resource** centralizes shared table behavior and status logic.

```mermaid
sequenceDiagram
participant User as "User"
participant DetailPage as "WarehouseStockDetail"
participant Table as "Filament Table"
participant ExportAction as "ExportAction"
participant Exporter as "WarehouseStockExporter"
participant Model as "InventoryBalance"
User->>DetailPage : Open warehouse stock detail
DetailPage->>Table : Build query with warehouse_id
Table-->>User : Display stock list
User->>ExportAction : Click "Ekspor Excel"
ExportAction->>Exporter : Dispatch exporter with scoped query
Exporter->>Model : Read inventory balance rows
Model-->>Exporter : Rows with item relations and stock_status
Exporter-->>ExportAction : Formatted export rows
ExportAction-->>User : Download Excel file
```

**Diagram sources**
- [WarehouseStockDetail.php:97-114](file://app/Filament/Pages/WarehouseStockDetail.php#L97-L114)
- [WarehouseStockExporter.php:15-54](file://app/Filament/Exports/WarehouseStockExporter.php#L15-L54)
- [InventoryBalance.php:28-69](file://app/Models/InventoryBalance.php#L28-L69)

## Detailed Component Analysis

### WarehouseStockExporter
The exporter maps inventory balance records to export columns. It also ensures exports run synchronously so they work without a queue worker.

Key behaviors:
- Exports item code, item name, division, category, on-hand quantity, minimum quantity, stock status, and last counted timestamp.
- Trims trailing zeros from decimal quantities while preserving integer-like strings.
- Converts stock status codes to localized labels.
- Formats timestamps to a readable date-time string.
- Overrides job connection to `sync`.

```mermaid
flowchart TD
Start(["Export Row"]) --> MapColumns["Map Columns"]
MapColumns --> ItemCode["item.item_code"]
MapColumns --> ItemName["item.item_name"]
MapColumns --> Division["item.division.name"]
MapColumns --> Category["item.category.name"]
MapColumns --> OnHand["quantity_on_hand<br/>trimQuantity()"]
MapColumns --> MinQty["minimum_quantity<br/>trimQuantity()"]
MapColumns --> Status["stock_status<br/>out→Habis<br/>low→Menipis<br/>default→Aman"]
MapColumns --> LastCounted["last_counted_at<br/>format d/m/Y H:i"]
OnHand --> TrimCheck{"Has decimal?"}
TrimCheck --> |Yes| TrimZeros["Remove trailing zeros and dot"]
TrimCheck --> |No| KeepValue["Keep original value"]
TrimZeros --> Output["Return formatted string"]
KeepValue --> Output
Output --> End(["Export Row Complete"])
```

**Diagram sources**
- [WarehouseStockExporter.php:15-44](file://app/Filament/Exports/WarehouseStockExporter.php#L15-L44)
- [WarehouseStockExporter.php:71-84](file://app/Filament/Exports/WarehouseStockExporter.php#L71-L84)

**Section sources**
- [WarehouseStockExporter.php:11-84](file://app/Filament/Exports/WarehouseStockExporter.php#L11-L84)

### WarehouseStockDetail
The detail page shows a single warehouse’s stock list and exposes the export action.

Key responsibilities:
- Mounts the selected warehouse.
- Computes summary metrics: total items, total quantity, low stock count, out-of-stock count.
- Builds a table with searchable, sortable columns.
- Adds filters for division and stock status.
- Adds header actions: create new stock entry and return to warehouse selection.
- Adds record actions: edit inventory balance.
- Adds toolbar bulk actions: transfer stock.
- Configures pagination and empty state messaging.
- Attaches the export action with the exporter and XLSX format.

```mermaid
classDiagram
class WarehouseStockDetail {
+mount(warehouse)
+getTitle()
+getSummary() array
+table(Table) Table
-warehouse : Warehouse
}
class InventoryBalance {
+warehouse()
+item()
+stockStatus
+scopeLowStock()
}
class InventoryBalanceResource {
+stockStatusColumn()
+stockStatusFilter()
+transferBulkAction()
}
WarehouseStockDetail --> InventoryBalance : "queries"
WarehouseStockDetail --> InventoryBalanceResource : "reuses columns, filters, bulk actions"
```

**Diagram sources**
- [WarehouseStockDetail.php:25-183](file://app/Filament/Pages/WarehouseStockDetail.php#L25-L183)
- [InventoryBalance.php:37-69](file://app/Models/InventoryBalance.php#L37-L69)
- [InventoryBalanceResource.php:66-102](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L66-L102)

**Section sources**
- [WarehouseStockDetail.php:25-183](file://app/Filament/Pages/WarehouseStockDetail.php#L25-L183)

### InventoryBalance Model
The model stores inventory balance data and computes stock status.

Key behaviors:
- Casts `quantity_on_hand` and `minimum_quantity` to decimals with three places.
- Casts `last_counted_at` to datetime.
- Computes `stock_status`:
  - `out` when on-hand is zero or less.
  - `low` when on-hand is greater than zero but less than or equal to minimum.
  - `ok` otherwise.
- Provides a `lowStock` scope for filtering balances at or below minimum quantity.

```mermaid
classDiagram
class InventoryBalance {
+warehouse_id
+item_id
+quantity_on_hand
+minimum_quantity
+last_counted_at
+warehouse()
+item()
+stockStatus
+scopeLowStock()
}
```

**Diagram sources**
- [InventoryBalance.php:13-69](file://app/Models/InventoryBalance.php#L13-L69)

**Section sources**
- [InventoryBalance.php:13-69](file://app/Models/InventoryBalance.php#L13-L69)

### InventoryBalanceResource
The resource centralizes shared table and form behavior for inventory balances.

Key behaviors:
- Reuses stock status column and filter across resources and pages.
- Defines forms for creating and editing inventory balances.
- Defines a table with columns, filters, record actions, and bulk transfer.
- Implements bulk transfer that validates quantities, groups by origin warehouse, and calls the stock movement service.

```mermaid
classDiagram
class InventoryBalanceResource {
+stockStatusColumn()
+stockStatusFilter()
+form(Schema)
+table(Table)
+transferBulkAction()
}
class InventoryBalance {
+stockStatus
+scopeLowStock()
}
InventoryBalanceResource --> InventoryBalance : "uses model and scopes"
```

**Diagram sources**
- [InventoryBalanceResource.php:66-102](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L66-L102)
- [InventoryBalanceResource.php:179-234](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L179-L234)
- [InventoryBalanceResource.php:236-425](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L236-L425)

**Section sources**
- [InventoryBalanceResource.php:66-102](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L66-L102)
- [InventoryBalanceResource.php:179-234](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L179-L234)
- [InventoryBalanceResource.php:236-425](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L236-L425)

### WarehouseStock Page
The warehouse selection page lists warehouses and shows aggregate stock information.

Key behaviors:
- Displays a navigation badge for low-stock balances.
- Provides a header action linking to the global inventory balance list.
- Loads warehouses with counts for total items, low stock, out of stock, and total quantity.
- Orders active warehouses first and then alphabetically by name.

**Section sources**
- [WarehouseStock.php:15-88](file://app/Filament/Pages/WarehouseStock.php#L15-L88)

### Blade Views
The views render the warehouse selection cards and the detail page summary metrics.

Key behaviors:
- Format numbers with locale-aware precision.
- Show inactive warehouse badges.
- Show low stock and out-of-stock badges.
- Render summary cards for total items, total quantity, low stock, and out of stock.

**Section sources**
- [warehouse-stock.blade.php:1-110](file://resources/views/filament/pages/warehouse-stock.blade.php#L1-L110)
- [warehouse-stock-detail.blade.php:1-51](file://resources/views/filament/pages/warehouse-stock-detail.blade.php#L1-L51)

## Dependency Analysis
The following diagram shows how the export feature depends on models, pages, and shared resource logic.

```mermaid
graph LR
DetailPage["WarehouseStockDetail"] --> Exporter["WarehouseStockExporter"]
DetailPage --> Resource["InventoryBalanceResource"]
Exporter --> Model["InventoryBalance"]
Resource --> Model
DetailPage --> View["warehouse-stock-detail.blade.php"]
PageSelect["WarehouseStock"] --> ViewSelect["warehouse-stock.blade.php"]
```

**Diagram sources**
- [WarehouseStockDetail.php:25-183](file://app/Filament/Pages/WarehouseStockDetail.php#L25-L183)
- [WarehouseStockExporter.php:11-84](file://app/Filament/Exports/WarehouseStockExporter.php#L11-L84)
- [InventoryBalanceResource.php:66-102](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L66-L102)
- [InventoryBalance.php:20-69](file://app/Models/InventoryBalance.php#L20-L69)
- [warehouse-stock-detail.blade.php:1-51](file://resources/views/filament/pages/warehouse-stock-detail.blade.php#L1-L51)
- [WarehouseStock.php:15-88](file://app/Filament/Pages/WarehouseStock.php#L15-L88)
- [warehouse-stock.blade.php:1-110](file://resources/views/filament/pages/warehouse-stock.blade.php#L1-L110)

**Section sources**
- [WarehouseStockDetail.php:25-183](file://app/Filament/Pages/WarehouseStockDetail.php#L25-L183)
- [WarehouseStockExporter.php:11-84](file://app/Filament/Exports/WarehouseStockExporter.php#L11-L84)
- [InventoryBalanceResource.php:66-102](file://app/Filament/Resources/InventoryBalances/InventoryBalanceResource.php#L66-L102)
- [InventoryBalance.php:20-69](file://app/Models/InventoryBalance.php#L20-L69)
- [warehouse-stock-detail.blade.php:1-51](file://resources/views/filament/pages/warehouse-stock-detail.blade.php#L1-L51)
- [WarehouseStock.php:15-88](file://app/Filament/Pages/WarehouseStock.php#L15-L88)
- [warehouse-stock.blade.php:1-110](file://resources/views/filament/pages/warehouse-stock.blade.php#L1-L110)

## Performance Considerations
- The exporter overrides the job connection to `sync`, which means exports run in the request process without requiring a queue worker. This simplifies deployment but can block the request for large datasets.
- For large exports, consider removing the synchronous override and running a queue worker to improve responsiveness.
- The detail page uses pagination with configurable page sizes, reducing memory pressure during table rendering.
- Summary metrics use aggregated SQL queries to avoid loading all rows into PHP.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:

| Issue | Likely Cause | Resolution |
|---|---|---|
| Export does not start | Queue worker not configured or sync mode disabled | Ensure the exporter runs synchronously or configure a queue worker. |
| Exported quantities have unwanted decimals | Quantity formatting not applied | Verify the exporter trims trailing zeros and preserves integers. |
| Wrong warehouse data exported | Export query not scoped | Confirm the export action modifies the query with the selected warehouse ID. |
| Stock status label incorrect | Status mapping mismatch | Check the exporter’s status mapping and the model’s `stock_status` attribute. |
| Export test fails | Export action not dispatched correctly | Use the test helper to assert the exporter is dispatched with the expected query scope. |

**Section sources**
- [WarehouseStockExporter.php:47-54](file://app/Filament/Exports/WarehouseStockExporter.php#L47-L54)
- [WarehouseStockDetail.php:105-114](file://app/Filament/Pages/WarehouseStockDetail.php#L105-L114)
- [WarehouseStockPageTest.php:248-286](file://tests/Feature/WarehouseStockPageTest.php#L248-L286)

## Conclusion
The warehouse stock export feature integrates Filament pages, a dedicated exporter, and shared resource logic to provide a clean user experience for viewing and exporting inventory balances. The exporter focuses on data mapping and formatting, while the pages handle filtering, summaries, and user actions. Tests validate that the export action dispatches the correct exporter with the proper query scope, ensuring reliable behavior.

[No sources needed since this section summarizes without analyzing specific files]