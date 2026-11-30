# Item Request Summary Page

<cite>
**Referenced Files in This Document**   
- [ItemRequestSummary.php](file://app/Filament/Pages/ItemRequestSummary.php)
- [item-request-summary.blade.php](file://resources/views/filament/pages/item-request-summary.blade.php)
- [ItemRequest.php](file://app/Models/ItemRequest.php)
- [ItemRequestLine.php](file://app/Models/ItemRequestLine.php)
- [Item.php](file://app/Models/Item.php)
- [InventoryBalance.php](file://app/Models/InventoryBalance.php)
- [Warehouse.php](file://app/Models/Warehouse.php)
- [ItemRequestService.php](file://app/Services/ItemRequestService.php)
- [ItemRequestSummaryTest.php](file://tests/Feature/ItemRequestSummaryTest.php)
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
The Item Request Summary page provides an aggregated view of requested items, their approval status, and available warehouse stock. It is a Filament admin page that displays:
- A compact statistics header with total requested items, pending quantity, approved quantity, and available stock.
- A table listing master items that have mapped request lines, including per-item pending, approved, rejected, and available stock values.
- Filters for warehouse stock scope, request date range, approval status, and division.

The page intentionally excludes request lines that are not yet mapped to a master item, so only meaningful inventory and approval data is shown.

## Project Structure
The feature spans a Filament page class, a Blade view, related Eloquent models, and tests that validate aggregation behavior.

```mermaid
graph TB
subgraph "Filament Admin"
Page["ItemRequestSummary Page"]
View["item-request-summary.blade.php"]
end
subgraph "Domain Models"
Item["Item"]
ItemRequest["ItemRequest"]
ItemRequestLine["ItemRequestLine"]
InventoryBalance["InventoryBalance"]
Warehouse["Warehouse"]
end
Page --> View
Page --> Item
Page --> ItemRequestLine
Page --> Warehouse
Item --> InventoryBalance
ItemRequestLine --> ItemRequest
ItemRequestLine --> Item
```

**Diagram sources**
- [ItemRequestSummary.php:27-43](file://app/Filament/Pages/ItemRequestSummary.php#L27-L43)
- [item-request-summary.blade.php:1-41](file://resources/views/filament/pages/item-request-summary.blade.php#L1-L41)
- [Item.php:127-135](file://app/Models/Item.php#L127-L135)
- [ItemRequest.php:75-83](file://app/Models/ItemRequest.php#L75-L83)
- [ItemRequestLine.php:56-64](file://app/Models/ItemRequestLine.php#L56-L64)
- [InventoryBalance.php:37-45](file://app/Models/InventoryBalance.php#L37-L45)
- [Warehouse.php:27-30](file://app/Models/Warehouse.php#L27-L30)

**Section sources**
- [ItemRequestSummary.php:27-43](file://app/Filament/Pages/ItemRequestSummary.php#L27-L43)
- [item-request-summary.blade.php:1-41](file://resources/views/filament/pages/item-request-summary.blade.php#L1-L41)

## Core Components
- Filament Page: Aggregates summary statistics and defines the table schema, filters, sorting, and pagination.
- Blade View: Renders the compact statistics cards and delegates rendering to the Filament table.
- Domain Models: Provide relationships between items, request headers, request lines, inventory balances, and warehouses.
- Tests: Validate aggregation logic, filter behavior, and rendered columns.

Key responsibilities:
- Compute totals for pending and approved quantities scoped by request creation date.
- Sum available stock across selected warehouses.
- Exclude unmapped request lines from results.
- Provide user-friendly labels, copyable codes, numeric formatting, and color-coded statuses.

**Section sources**
- [ItemRequestSummary.php:69-102](file://app/Filament/Pages/ItemRequestSummary.php#L69-L102)
- [ItemRequestSummary.php:104-234](file://app/Filament/Pages/ItemRequestSummary.php#L104-L234)
- [item-request-summary.blade.php:4-39](file://resources/views/filament/pages/item-request-summary.blade.php#L4-L39)
- [ItemRequestSummaryTest.php:28-57](file://tests/Feature/ItemRequestSummaryTest.php#L28-L57)

## Architecture Overview
The page uses a single query pipeline to aggregate request-line quantities and inventory balances per item. The view calls into the page’s statistics method, which reuses the filtered table query to ensure consistency between the stats and the table rows.

```mermaid
sequenceDiagram
participant User as "Admin User"
participant Page as "ItemRequestSummary"
participant View as "Blade View"
participant DB as "Database"
User->>Page : Load page
Page->>View : Render view
View->>Page : getSummaryStats()
Page->>Page : getFilteredTableQuery()
Page->>DB : Aggregate counts and sums over filtered rows
DB-->>Page : {items, pending_quantity, approved_quantity, available_stock}
Page-->>View : Stats array
View-->>User : Display stats + table
```

**Diagram sources**
- [ItemRequestSummary.php:69-102](file://app/Filament/Pages/ItemRequestSummary.php#L69-L102)
- [item-request-summary.blade.php:4-12](file://resources/views/filament/pages/item-request-summary.blade.php#L4-L12)

## Detailed Component Analysis

### ItemRequestSummary Page
Responsibilities:
- Define navigation metadata and register the Blade view.
- Provide a header action linking to the item requests list.
- Compute summary statistics based on the active table filters.
- Build the table with columns for item code, name, division, unit of measure, pending/approved/rejected quantities, and available stock.
- Implement filters:
  - Warehouse selection (multi-select), defaulting to configured warehouse when present.
  - Request date range filter applied through request line relationships.
  - Approval status filter for pending or approved lines.
  - Division relationship filter.
- Set default sort, pagination options, and empty state messaging.

Data aggregation:
- Uses Eloquent `withSum` to compute:
  - Pending request quantity for lines with pending approval status.
  - Approved request quantity for lines with approved status.
  - Rejected request quantity for lines with rejected status.
  - Available stock by summing inventory balances, optionally scoped to selected warehouses.
- Excludes items without any mapped request lines.

Filters and scoping:
- Date range filtering applies to the parent request’s creation date via nested relationships.
- Warehouse filter affects only the available stock column; it does not hide items lacking stock in selected warehouses.

```mermaid
flowchart TD
Start(["getSummaryQuery"]) --> GetWarehouses["Read selected warehouse IDs"]
GetWarehouses --> BuildBase["Start from Item model"]
BuildBase --> HasLines["Require mapped request lines"]
HasLines --> WithSums["Compute withSum:<br/>pending_request_quantity<br/>approved_request_quantity<br/>rejected_request_quantity<br/>available_stock"]
WithSums --> ApplyWarehouse["Scope available_stock to selected warehouses"]
ApplyWarehouse --> ReturnQuery["Return Eloquent Builder"]
```

**Diagram sources**
- [ItemRequestSummary.php:236-279](file://app/Filament/Pages/ItemRequestSummary.php#L236-L279)
- [ItemRequestSummary.php:281-321](file://app/Filament/Pages/ItemRequestSummary.php#L281-L321)

**Section sources**
- [ItemRequestSummary.php:27-62](file://app/Filament/Pages/ItemRequestSummary.php#L27-L62)
- [ItemRequestSummary.php:69-102](file://app/Filament/Pages/ItemRequestSummary.php#L69-L102)
- [ItemRequestSummary.php:104-234](file://app/Filament/Pages/ItemRequestSummary.php#L104-L234)
- [ItemRequestSummary.php:236-321](file://app/Filament/Pages/ItemRequestSummary.php#L236-L321)

### Blade View
Responsibilities:
- Format numbers using the application locale.
- Render four stat cards:
  - Total requested items.
  - Pending quantity (warning color).
  - Approved quantity (success color).
  - Available stock (primary or danger color depending on value).
- Delegate table rendering to the page component.

Formatting:
- Uses a helper closure to format floats with up to three decimal places according to the current locale.

**Section sources**
- [item-request-summary.blade.php:1-41](file://resources/views/filament/pages/item-request-summary.blade.php#L1-L41)

### Data Model Relationships
- Item:
  - Has many request lines and inventory balances.
  - Belongs to base unit of measure and division.
- ItemRequest:
  - Header for multiple request lines.
  - Tracks overall status and approval metadata.
- ItemRequestLine:
  - Represents a requested item line with approval status and approved quantity.
  - Links back to the request header and the master item.
- InventoryBalance:
  - Stores per-warehouse stock levels per item.
- Warehouse:
  - Represents storage locations used for stock scoping.

```mermaid
classDiagram
class Item {
+string item_code
+string item_name
+baseUom()
+division()
+itemRequestLines()
+inventoryBalances()
}
class ItemRequest {
+string status
+lines()
}
class ItemRequestLine {
+decimal quantity
+decimal approved_quantity
+string approval_status
+request()
+item()
}
class InventoryBalance {
+decimal quantity_on_hand
+warehouse()
+item()
}
class Warehouse {
+string name
+balances()
}
Item --> "1..*" ItemRequestLine : "has many"
ItemRequest --> "1..*" ItemRequestLine : "has many"
Item --> "1..*" InventoryBalance : "has many"
Warehouse --> "1..*" InventoryBalance : "has many"
ItemRequestLine --> Item : "belongs to"
ItemRequestLine --> ItemRequest : "belongs to"
InventoryBalance --> Warehouse : "belongs to"
InventoryBalance --> Item : "belongs to"
```

**Diagram sources**
- [Item.php:67-135](file://app/Models/Item.php#L67-L135)
- [ItemRequest.php:75-83](file://app/Models/ItemRequest.php#L75-L83)
- [ItemRequestLine.php:56-64](file://app/Models/ItemRequestLine.php#L56-L64)
- [InventoryBalance.php:37-45](file://app/Models/InventoryBalance.php#L37-L45)
- [Warehouse.php:27-30](file://app/Models/Warehouse.php#L27-L30)

### Approval Flow Context
While the summary page reads existing approval states, the approval workflow itself is implemented in a service that updates request lines, transfers stock, and sets request-level status. Understanding this flow helps explain why the summary shows both pending and approved quantities.

```mermaid
sequenceDiagram
participant Admin as "Admin"
participant Service as "ItemRequestService"
participant Lines as "ItemRequestLine"
participant Stock as "StockMovementService"
participant Request as "ItemRequest"
Admin->>Service : approve(request, decisions)
Service->>Service : validate origin/destination warehouses
Service->>Lines : iterate lines and apply decisions
Service->>Stock : transferMany(approved items)
Service->>Lines : update approval_status and approved_quantity
Service->>Request : resolveStatus and persist
Service-->>Admin : updated request
```

**Diagram sources**
- [ItemRequestService.php:22-186](file://app/Services/ItemRequestService.php#L22-L186)
- [ItemRequestService.php:227-239](file://app/Services/ItemRequestService.php#L227-L239)

**Section sources**
- [ItemRequestService.php:22-186](file://app/Services/ItemRequestService.php#L22-L186)
- [ItemRequestService.php:188-222](file://app/Services/ItemRequestService.php#L188-L222)
- [ItemRequestService.php:227-256](file://app/Services/ItemRequestService.php#L227-L256)

## Dependency Analysis
The page depends on:
- Eloquent models for querying and aggregating data.
- Filament components for tables, filters, and actions.
- Blade for presentation.
- Tests for validating behavior.

```mermaid
graph LR
Page["ItemRequestSummary.php"] --> View["item-request-summary.blade.php"]
Page --> ItemModel["Item.php"]
Page --> LineModel["ItemRequestLine.php"]
Page --> WarehouseModel["Warehouse.php"]
ItemModel --> BalanceModel["InventoryBalance.php"]
LineModel --> RequestModel["ItemRequest.php"]
Page -. "approval workflow context" .-> Service["ItemRequestService.php"]
```

**Diagram sources**
- [ItemRequestSummary.php:27-43](file://app/Filament/Pages/ItemRequestSummary.php#L27-L43)
- [item-request-summary.blade.php:1-41](file://resources/views/filament/pages/item-request-summary.blade.php#L1-L41)
- [Item.php:127-135](file://app/Models/Item.php#L127-L135)
- [ItemRequestLine.php:56-64](file://app/Models/ItemRequestLine.php#L56-L64)
- [Warehouse.php:27-30](file://app/Models/Warehouse.php#L27-L30)
- [InventoryBalance.php:37-45](file://app/Models/InventoryBalance.php#L37-L45)
- [ItemRequest.php:75-83](file://app/Models/ItemRequest.php#L75-L83)
- [ItemRequestService.php:22-186](file://app/Services/ItemRequestService.php#L22-L186)

**Section sources**
- [ItemRequestSummary.php:27-43](file://app/Filament/Pages/ItemRequestSummary.php#L27-L43)
- [item-request-summary.blade.php:1-41](file://resources/views/filament/pages/item-request-summary.blade.php#L1-L41)
- [ItemRequestService.php:22-186](file://app/Services/ItemRequestService.php#L22-L186)

## Performance Considerations
- Single aggregated query: The page builds one Eloquent builder with `withSum` to minimize N+1 queries and reduce database round trips.
- Filter reuse: Summary statistics reuse the filtered table query, ensuring consistent results without additional heavy computations.
- Warehouse scoping: When no warehouses are selected, available stock aggregates across all balances; selecting specific warehouses narrows the aggregation.
- Pagination: Default pagination reduces payload size for large datasets.
- Indexing considerations: Ensure indexes exist on frequently filtered columns such as request creation dates, approval status, and warehouse identifiers to optimize query performance.

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and resolutions:
- Unmapped request lines do not appear:
  - The page requires mapped request lines; lines without a master item are excluded. Map the line to a master item to include it in the summary.
- No stock appears for an item:
  - Verify inventory balances exist for the selected warehouse(s). The warehouse filter scopes available stock but does not hide items.
- Statistics differ from table rows:
  - Confirm active filters (date range, approval status, division, warehouse) are identical for both stats and table.
- Approval-related fields show zero:
  - Check whether request lines have been approved. Only approved lines contribute to approved quantity.
- Warehouse defaults not applied:
  - The default warehouse comes from settings; ensure the setting is configured.

Validation and error handling in the approval service:
- Requires valid origin and destination warehouses.
- Prevents same origin and destination.
- Requires active warehouses.
- Validates per-line decisions and rejection notes.
- Ensures approved quantities are positive and within requested amounts.

**Section sources**
- [ItemRequestSummary.php:236-321](file://app/Filament/Pages/ItemRequestSummary.php#L236-L321)
- [ItemRequestService.php:30-56](file://app/Services/ItemRequestService.php#L30-L56)
- [ItemRequestService.php:83-136](file://app/Services/ItemRequestService.php#L83-L136)
- [ItemRequestService.php:151-186](file://app/Services/ItemRequestService.php#L151-L186)

## Conclusion
The Item Request Summary page consolidates request approvals and warehouse stock into a clear, filterable overview. It focuses on mapped items, aggregates pending and approved quantities by request date, and shows available stock scoped to selected warehouses. The design emphasizes efficient aggregation, consistent filtering, and actionable insights for administrators managing item requests and inventory movements.

[No sources needed since this section summarizes without analyzing specific files]