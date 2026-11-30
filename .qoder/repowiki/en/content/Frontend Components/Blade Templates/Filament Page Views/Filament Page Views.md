Now I have a comprehensive understanding of the new Item Request Summary page. Let me update the documentation to include this new feature while maintaining the existing structure and adding the new section.

# Filament Page Views

<cite>
**Referenced Files in This Document**
- [BatchRealization.php](file://app/Filament/Pages/BatchRealization.php)
- [bom-builder.blade.php](file://resources/views/filament/pages/bom-builder.blade.php)
- [BomBuilder.php](file://app/Filament/Pages/BomBuilder.php)
- [StockCard.php](file://app/Filament/Pages/StockCard.php)
- [stock-card.blade.php](file://resources/views/filament/pages/stock-card.blade.php)
- [Warehouse.php](file://app/Filament/Pages/Warehouse.php)
- [warehouse.blade.php](file://resources/views/filament/pages/warehouse.blade.php)
- [InventoryBalanceSummary.php](file://app/Filament/Pages/InventoryBalanceSummary.php)
- [inventory-balance-summary.blade.php](file://resources/views/filament/pages/inventory-balance-summary.blade.php)
- [ItemRequestSummary.php](file://app/Filament/Pages/ItemRequestSummary.php)
- [item-request-summary.blade.php](file://resources/views/filament/pages/item-request-summary.blade.php)
</cite>

## Update Summary
**Changes Made**
- Added new Item Request Summary page documentation with responsive grid layouts and color-coded indicators
- Updated project structure diagram to include the new page
- Enhanced detailed component analysis with the new Item Request Summary functionality
- Added comprehensive coverage of Tailwind CSS v4 styling and responsive design patterns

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
This document explains the Filament-specific page templates used by the application: batch-realization, bom-builder, stock-card, warehouse, inventory-balance-summary, and item-request-summary. It covers how each page integrates with Filament's page architecture, how data is bound through Livewire state and Blade views, which interactive elements are used, and how styling and responsive behavior are implemented. It also provides guidance for creating new Filament pages and customizing existing ones.

## Project Structure
The pages live under `app/Filament/Pages` as Filament `Page` classes. Each page declares a Blade view under `resources/views/filament/pages`. Simple table-only pages render only `$this->table`, while more complex pages like BomBuilder embed additional UI sections, forms, tables, and custom CSS. The new Item Request Summary page demonstrates modern responsive grid layouts with Tailwind CSS v4 styling and color-coded indicators.

```mermaid
graph TB
subgraph "Filament Pages"
BR["BatchRealization.php"]
BB["BomBuilder.php"]
SC["StockCard.php"]
WH["Warehouse.php"]
IBS["InventoryBalanceSummary.php"]
IRS["ItemRequestSummary.php"]
end
subgraph "Blade Views"
BRV["batch-realization.blade.php"]
BBV["bom-builder.blade.php"]
SCV["stock-card.blade.php"]
WHV["warehouse.blade.php"]
IBV["inventory-balance-summary.blade.php"]
IRSV["item-request-summary.blade.php"]
end
BR --> BRV
BB --> BBV
SC --> SCV
WH --> WHV
IBS --> IBV
IRS --> IRSV
```

**Diagram sources**
- [BatchRealization.php:33](file://app/Filament/Pages/BatchRealization.php#L33)
- [BomBuilder.php:42](file://app/Filament/Pages/BomBuilder.php#L42)
- [StockCard.php:31](file://app/Filament/Pages/StockCard.php#L31)
- [Warehouse.php:20](file://app/Filament/Pages/Warehouse.php#L20)
- [InventoryBalanceSummary.php:32](file://app/Filament/Pages/InventoryBalanceSummary.php#L32)
- [ItemRequestSummary.php:43](file://app/Filament/Pages/ItemRequestSummary.php#L43)

**Section sources**
- [BatchRealization.php:19-33](file://app/Filament/Pages/BatchRealization.php#L19-L33)
- [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42)
- [StockCard.php:17-31](file://app/Filament/Pages/StockCard.php#L17-L31)
- [Warehouse.php:8-20](file://app/Filament/Pages/Warehouse.php#L8-L20)
- [InventoryBalanceSummary.php:18-32](file://app/Filament/Pages/InventoryBalanceSummary.php#L18-L32)
- [ItemRequestSummary.php:27-48](file://app/Filament/Pages/ItemRequestSummary.php#L27-L48)

## Core Components
Each page follows a consistent pattern:
- Extend `Filament\Pages\Page`.
- Optionally implement `HasTable` and use `InteractsWithTable` to define a Filament table.
- Set navigation metadata such as group, label, title, icon, and sort order.
- Bind a Blade view via `$view`.
- Provide a subheading through `getSubheading()` where helpful.

Simple pages (BatchRealization, StockCard, InventoryBalanceSummary, ItemRequestSummary) primarily render a table inside the default Filament panel layout. The Warehouse page is a placeholder that renders a Filament section. BomBuilder is a rich interactive page combining a table, a form, a tree editor, tabs, statistics, and custom CSS. The Item Request Summary page introduces modern responsive grid layouts with color-coded statistical indicators.

**Section sources**
- [BatchRealization.php:19-38](file://app/Filament/Pages/BatchRealization.php#L19-L38)
- [StockCard.php:17-36](file://app/Filament/Pages/StockCard.php#L17-L36)
- [InventoryBalanceSummary.php:18-37](file://app/Filament/Pages/InventoryBalanceSummary.php#L18-L37)
- [Warehouse.php:8-20](file://app/Filament/Pages/Warehouse.php#L8-L20)
- [ItemRequestSummary.php:27-48](file://app/Filament/Pages/ItemRequestSummary.php#L27-L48)
- [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42)

## Architecture Overview
At runtime, Filament resolves the page class, instantiates it, and renders its Blade view. For table-based pages, the view outputs `$this->table`, which is built in the page class using Filament's table builder. For BomBuilder, the view additionally renders a Livewire-powered interactive BOM editor with Alpine.js drag-and-drop interactions. The Item Request Summary page extends this pattern with a responsive statistical dashboard above the table.

```mermaid
sequenceDiagram
participant User as "User"
participant Router as "Filament Router"
participant Page as "Page Class"
participant View as "Blade View"
participant Table as "Filament Table"
participant DB as "Database Models"
User->>Router : Navigate to page URL
Router->>Page : Instantiate page class
Page->>View : Render $view
alt Table-only page
View->>Table : Render $this->table
Table->>DB : Query records
DB-->>Table : Eloquent results
Table-->>View : HTML table
View-->>User : Rendered page
else Item Request Summary
View->>Page : getSummaryStats()
Page->>DB : Aggregate request quantities and stock
DB-->>Page : Statistical data
View-->>User : Responsive grid + table
else BomBuilder page
View->>Page : Call helper methods (rootItem, tree, summary, etc.)
Page->>DB : Load items, components, balances
DB-->>Page : Data structures
View-->>User : Interactive BOM UI
end
```

**Diagram sources**
- [BatchRealization.php:40-110](file://app/Filament/Pages/BatchRealization.php#L40-L110)
- [StockCard.php:38-127](file://app/Filament/Pages/StockCard.php#L38-L127)
- [InventoryBalanceSummary.php:39-105](file://app/Filament/Pages/InventoryBalanceSummary.php#L39-L105)
- [ItemRequestSummary.php:69-102](file://app/Filament/Pages/ItemRequestSummary.php#L69-L102)
- [bom-builder.blade.php:1-28](file://resources/views/filament/pages/bom-builder.blade.php#L1-L28)

## Detailed Component Analysis

### Batch Realization Page
Purpose:
- Show production batches with planned vs actual output and material shortage indicators.
- Provide quick actions to open batch details or view the batch resource.

Key behaviors:
- Navigation metadata places the page under the "Produksi" group.
- A Filament table queries `ProductionBatch` with aggregated columns for planned quantity, actual output, materials count, and shortage.
- Status column uses enum options and color mapping.
- Filters allow filtering by status.
- Record actions link to detail and view pages.

Data binding:
- Table columns bind directly to Eloquent attributes and computed states.
- Actions generate URLs using Filament's page/resource URL helpers.

Styling and responsiveness:
- Uses Filament table badges, colors, and sortable/searchable columns.
- Empty state messaging guides users when no batches exist.

```mermaid
flowchart TD
Start(["Render BatchRealization"]) --> BuildTable["Build Filament Table"]
BuildTable --> Query["Query ProductionBatch<br/>with sums and counts"]
Query --> Columns["Define columns:<br/>code, status, planned, actual, materials, shortage, dates"]
Columns --> Filters["Add status filter"]
Filters --> Actions["Add record actions:<br/>detail, view"]
Actions --> Render["Render table in Blade view"]
Render --> End(["Display page"])
```

**Diagram sources**
- [BatchRealization.php:40-110](file://app/Filament/Pages/BatchRealization.php#L40-L110)
- [batch-realization.blade.php:1-4](file://resources/views/filament/pages/batch-realization.blade.php#L1-L4)

**Section sources**
- [BatchRealization.php:19-38](file://app/Filament/Pages/BatchRealization.php#L19-L38)
- [BatchRealization.php:40-110](file://app/Filament/Pages/BatchRealization.php#L40-L110)
- [batch-realization.blade.php:1-4](file://resources/views/filament/pages/batch-realization.blade.php#L1-L4)

### Bom Builder Page
Purpose:
- Allow users to compose bill-of-materials (BOM) trees for finished goods or semi-finished items.
- Provide a library of components, template reuse, drag-and-drop reordering, active/inactive toggles, notes, quantities, cost summaries, and CSV export.

Key behaviors:
- Navigation metadata places the page under "Produksi".
- A top-level table lists items that already have compositions, with actions to manage or use as template.
- A form binds the selected parent item via an infinite select component.
- State properties track groups, dirty flags, collapsed nodes, visible depth, search terms, and add-panel context.
- Methods handle adding/removing/moving rows, updating quantities and notes, toggling active state, clearing composition, applying templates, and exporting CSV.
- The Blade view renders a two-column layout: left sidebar for library and templates; right work area for root info, stats, tabs, tree editor, shopping list, and save/discard actions.
- Custom CSS defines variables for light/dark themes, grid layout, cards, chips, tree rows, and responsive scrolling.

Data binding:
- Livewire properties (`groups`, `dirtyGroups`, `collapsed`, `visibleLevel`, `search`, `addParentId`, `productionQty`) are bound to inputs and actions.
- Blade computes derived data via page methods (`rootItem`, `tree`, `summary`, `shoppingList`, `libraryItems`, `templateItems`, `addOptions`).
- Filament table and form integrate with Livewire updates.

Interactive elements:
- Drag-and-drop using Alpine.js event handlers on library items and tree rows.
- Tabs switch between BOM structure and shopping list.
- Inline inputs update quantities and notes with debounced Livewire bindings.
- Buttons trigger server-side mutations via `wire:click`.

Styling and responsiveness:
- CSS variables adapt to dark mode.
- Grid layout stacks on small screens due to flex/grid defaults.
- Sticky sidebar and scrollable tree improve usability on large BOMs.

```mermaid
classDiagram
class BomBuilder {
+mount()
+form(schema)
+table(table)
+save()
+discardChanges()
+clearComposition()
+setTab(tab)
+setVisibleLevel(level)
+toggleCollapsed(itemId)
+openAdd(parentId)
+closeAdd()
+pickComponent(itemId)
+addToRoot(itemId)
+addComponent(parentId, itemId, index)
+removeRow(parentId, index)
+updateQuantity(parentId, index, value)
+updateNote(parentId, index, value)
+toggleActive(parentId, index)
+moveRow(sourceParentId, index, targetParentId, targetIndex, position)
+exportCsv()
+loadComposition(itemId, notify)
+applyTemplate(data)
+loadTemplate(itemId)
+insertTemplate(itemId)
+rootId()
+rootItem()
}
class Item {
+getKey()
+item_code
+item_name
+standard_cost
+baseUom
}
BomBuilder --> Item : "reads/writes"
```

**Diagram sources**
- [BomBuilder.php:107-118](file://app/Filament/Pages/BomBuilder.php#L107-L118)
- [BomBuilder.php:214-265](file://app/Filament/Pages/BomBuilder.php#L214-L265)
- [BomBuilder.php:291-332](file://app/Filament/Pages/BomBuilder.php#L291-L332)
- [BomBuilder.php:374-400](file://app/Filament/Pages/BomBuilder.php#L374-L400)
- [BomBuilder.php:455-503](file://app/Filament/Pages/BomBuilder.php#L455-L503)
- [BomBuilder.php:516-551](file://app/Filament/Pages/BomBuilder.php#L516-L551)
- [BomBuilder.php:553-612](file://app/Filament/Pages/BomBuilder.php#L553-L612)
- [BomBuilder.php:614-670](file://app/Filament/Pages/BomBuilder.php#L614-L670)
- [BomBuilder.php:672-714](file://app/Filament/Pages/BomBuilder.php#L672-L714)
- [BomBuilder.php:721-761](file://app/Filament/Pages/BomBuilder.php#L721-L761)
- [BomBuilder.php:791-800](file://app/Filament/Pages/BomBuilder.php#L791-L800)

```mermaid
sequenceDiagram
participant User as "User"
participant View as "bom-builder.blade.php"
participant Page as "BomBuilder"
participant DB as "Models"
User->>View : Open page
View->>Page : rootItem(), tree(), summary(), shoppingList()
Page->>DB : Load items, components, balances
DB-->>Page : Data structures
Page-->>View : Computed arrays and objects
View-->>User : Render BOM editor
User->>View : Click "+" on library item
View->>Page : addToRoot(itemId)
Page->>Page : addComponent(rootId, itemId)
Page->>DB : Persist changes on save
DB-->>Page : Success
Page-->>View : Update state and notifications
```

**Diagram sources**
- [bom-builder.blade.php:30-94](file://resources/views/filament/pages/bom-builder.blade.php#L30-L94)
- [BomBuilder.php:439-503](file://app/Filament/Pages/BomBuilder.php#L439-L503)
- [BomBuilder.php:291-332](file://app/Filament/Pages/BomBuilder.php#L291-L332)

**Section sources**
- [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42)
- [BomBuilder.php:107-118](file://app/Filament/Pages/BomBuilder.php#L107-L118)
- [BomBuilder.php:214-265](file://app/Filament/Pages/BomBuilder.php#L214-L265)
- [BomBuilder.php:291-332](file://app/Filament/Pages/BomBuilder.php#L291-L332)
- [BomBuilder.php:374-400](file://app/Filament/Pages/BomBuilder.php#L374-L400)
- [BomBuilder.php:455-503](file://app/Filament/Pages/BomBuilder.php#L455-L503)
- [BomBuilder.php:516-551](file://app/Filament/Pages/BomBuilder.php#L516-L551)
- [BomBuilder.php:553-612](file://app/Filament/Pages/BomBuilder.php#L553-L612)
- [BomBuilder.php:614-670](file://app/Filament/Pages/BomBuilder.php#L614-L670)
- [BomBuilder.php:672-714](file://app/Filament/Pages/BomBuilder.php#L672-L714)
- [BomBuilder.php:721-761](file://app/Filament/Pages/BomBuilder.php#L721-L761)
- [bom-builder.blade.php:1-28](file://resources/views/filament/pages/bom-builder.blade.php#L1-L28)
- [bom-builder.blade.php:30-94](file://resources/views/filament/pages/bom-builder.blade.php#L30-L94)
- [bom-builder.blade.php:96-137](file://resources/views/filament/pages/bom-builder.blade.php#L96-L137)
- [bom-builder.blade.php:138-437](file://resources/views/filament/pages/bom-builder.blade.php#L138-L437)

### Stock Card Page
Purpose:
- Display inventory movement history with running balance per item and warehouse.
- Support filtering by item, warehouse, and production batch.

Key behaviors:
- Navigation metadata places the page under "Gudang".
- Table query selects raw movement rows and calculates a running balance using a window function partitioned by item and warehouse.
- Columns show time, item code/name, warehouse, type (incoming/outgoing), quantities, running balance, batch reference, and optional fields.
- Filters include searchable item dropdown, warehouse relationship filter, and production batch filter.

Data binding:
- Column state functions format incoming/outgoing values and apply colors based on movement type.
- Number formatting uses locale-aware utilities.

Styling and responsiveness:
- Filament table badges and toggleable columns keep the interface clean.
- Pagination supports larger datasets.

```mermaid
flowchart TD
Start(["Render StockCard"]) --> BuildQuery["Build query with running balance"]
BuildQuery --> Columns["Define columns:<br/>time, item, warehouse, type, qty_in/out, balance, batch, reference, note"]
Columns --> Filters["Add filters:<br/>item_id, warehouse_id, production_batch_id"]
Filters --> Render["Render table in Blade view"]
Render --> End(["Display page"])
```

**Diagram sources**
- [StockCard.php:38-127](file://app/Filament/Pages/StockCard.php#L38-L127)
- [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)

**Section sources**
- [StockCard.php:17-36](file://app/Filament/Pages/StockCard.php#L17-L36)
- [StockCard.php:38-127](file://app/Filament/Pages/StockCard.php#L38-L127)
- [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)

### Warehouse Page
Purpose:
- Placeholder page introducing the warehouse hub and pointing users to related menus.

Key behaviors:
- Navigation metadata sets label and sort order but disables automatic registration.
- Blade view renders a Filament section with heading, description, and icon.

Styling and responsiveness:
- Uses Filament section component and Tailwind utility classes for text color in light/dark modes.

**Section sources**
- [Warehouse.php:8-20](file://app/Filament/Pages/Warehouse.php#L8-L20)
- [warehouse.blade.php:1-14](file://resources/views/filament/pages/warehouse.blade.php#L1-L14)

### Inventory Balance Summary Page
Purpose:
- Summarize total stock across warehouses per item.
- Allow filtering by multiple warehouses, item type, category, brand, and stock status.

Key behaviors:
- Navigation metadata places the page under "Gudang".
- Table query aggregates `total_stock_all_warehouses` using `withSum`, scoped by selected warehouses.
- Filters include multiple-select warehouse filter, relationship filters for type/category/brand, and a stock status filter that scopes items with or without stock.

Data binding:
- Helper methods extract selected warehouse IDs from table filters and apply them to both the summary query and filter scoping callbacks.

Styling and responsiveness:
- Filament table badges and toggleable columns provide clarity.
- Pagination and sorting support large inventories.

```mermaid
flowchart TD
Start(["Render InventoryBalanceSummary"]) --> GetFilters["Extract selected warehouse IDs"]
GetFilters --> BuildQuery["Build Item query with withSum scoped by warehouses"]
BuildQuery --> Columns["Define columns:<br/>code, name, type, category, brand, total_stock"]
Columns --> Filters["Add filters:<br/>warehouse_id, item_type_id, category_id, brand_id, stock_status"]
Filters --> Render["Render table in Blade view"]
Render --> End(["Display page"])
```

**Diagram sources**
- [InventoryBalanceSummary.php:39-105](file://app/Filament/Pages/InventoryBalanceSummary.php#L39-L105)
- [InventoryBalanceSummary.php:107-165](file://app/Filament/Pages/InventoryBalanceSummary.php#L107-L165)
- [inventory-balance-summary.blade.php:1-4](file://resources/views/filament/pages/inventory-balance-summary.blade.php#L1-L4)

**Section sources**
- [InventoryBalanceSummary.php:18-37](file://app/Filament/Pages/InventoryBalanceSummary.php#L18-L37)
- [InventoryBalanceSummary.php:39-105](file://app/Filament/Pages/InventoryBalanceSummary.php#L39-L105)
- [InventoryBalanceSummary.php:107-165](file://app/Filament/Pages/InventoryBalanceSummary.php#L107-L165)
- [inventory-balance-summary.blade.php:1-4](file://resources/views/filament/pages/inventory-balance-summary.blade.php#L1-L4)

### Item Request Summary Page
**Updated** - New addition showcasing modern responsive design patterns with Tailwind CSS v4

Purpose:
- Display a comprehensive summary of item requests with pending and approved quantities alongside available stock levels.
- Provide responsive statistical indicators with color-coded visual feedback for better user experience.
- Enable advanced filtering by warehouse, date range, approval status, and division.

Key behaviors:
- Navigation metadata places the page under "Permintaan Barang" group with appropriate icon and sort order.
- Responsive grid layout displays four key metrics: total items requested, pending quantity (warning color), approved quantity (success color), and available stock (dynamic color based on availability).
- Advanced table with comprehensive filtering capabilities including warehouse selection, date range picker, approval status filter, and division filter.
- Header action provides quick access to the full item request list.

Data binding:
- `getSummaryStats()` method aggregates data from filtered table query, calculating totals for items, pending/approved quantities, and available stock.
- Complex query builder constructs aggregations using `withSum` for different approval statuses and inventory balances.
- Filter state extraction methods handle warehouse selection and date range parsing.

Interactive elements:
- Responsive grid adapts from 2 columns on mobile to 4 columns on larger screens.
- Color-coded indicators provide immediate visual feedback (warning for pending, success for approved, dynamic for stock levels).
- Copy-to-clipboard functionality for item codes.
- Toggleable columns for customizable table display.

Styling and responsiveness:
- Modern Tailwind CSS v4 grid system with responsive breakpoints (`grid-cols-2 sm:grid-cols-4`).
- Dark mode support with proper color variants for all UI elements.
- Compact card design with borders and shadows for improved visual hierarchy.
- Professional typography with appropriate font weights and sizes.

```mermaid
flowchart TD
Start(["Render ItemRequestSummary"]) --> Stats["Calculate summary statistics"]
Stats --> Grid["Render responsive grid with 4 stat cards"]
Grid --> Table["Render comprehensive table"]
Table --> Filters["Apply filters:<br/>warehouse, date range,<br/>approval status, division"]
Filters --> Columns["Display columns:<br/>item code/name, division,<br/>pending/approved/rejected qty,<br/>available stock"]
Columns --> End(["Display enhanced dashboard"])
```

**Diagram sources**
- [ItemRequestSummary.php:69-102](file://app/Filament/Pages/ItemRequestSummary.php#L69-L102)
- [ItemRequestSummary.php:104-234](file://app/Filament/Pages/ItemRequestSummary.php#L104-L234)
- [item-request-summary.blade.php:14-37](file://resources/views/filament/pages/item-request-summary.blade.php#L14-L37)

**Section sources**
- [ItemRequestSummary.php:27-48](file://app/Filament/Pages/ItemRequestSummary.php#L27-L48)
- [ItemRequestSummary.php:69-102](file://app/Filament/Pages/ItemRequestSummary.php#L69-L102)
- [ItemRequestSummary.php:104-234](file://app/Filament/Pages/ItemRequestSummary.php#L104-L234)
- [ItemRequestSummary.php:236-321](file://app/Filament/Pages/ItemRequestSummary.php#L236-L321)
- [item-request-summary.blade.php:1-41](file://resources/views/filament/pages/item-request-summary.blade.php#L1-L41)

## Dependency Analysis
Common dependencies across these pages:
- Filament Page base class and optional HasTable contract.
- Eloquent models for domain data (e.g., ProductionBatch, InventoryMovement, Item, Warehouse).
- Filament Tables for listing, filtering, sorting, and actions.
- Blade views for rendering content within the Filament panel layout.

Coupling patterns:
- Table-only pages are loosely coupled: they depend mainly on models and Filament table builders.
- BomBuilder is more tightly coupled: it depends on custom form components, services for calculations, and extensive client-side interactivity.
- ItemRequestSummary demonstrates moderate coupling with complex aggregation logic and responsive UI components.

Potential circular dependencies:
- No direct circular imports observed among these page classes.
- Heavy reliance on model relationships requires careful eager loading to avoid N+1 queries.

External integrations:
- Filament panels, tables, forms, notifications, and Blade components.
- Database layer via Eloquent.

```mermaid
graph LR
BR["BatchRealization"] --> PB["ProductionBatch Model"]
SC["StockCard"] --> IM["InventoryMovement Model"]
IBS["InventoryBalanceSummary"] --> ITM["Item Model"]
IBS --> W["Warehouse Model"]
IRS["ItemRequestSummary"] --> ITM
IRS --> IRL["ItemRequestLine Model"]
IRS --> IRS2["ItemRequestSetting Model"]
IRS --> W
BB["BomBuilder"] --> ITM
BB --> IC["ItemComponent Model"]
BB --> IB["InventoryBalance Model"]
```

**Diagram sources**
- [BatchRealization.php:5-7](file://app/Filament/Pages/BatchRealization.php#L5-L7)
- [StockCard.php:5-6](file://app/Filament/Pages/StockCard.php#L5-L6)
- [InventoryBalanceSummary.php:5-6](file://app/Filament/Pages/InventoryBalanceSummary.php#L5-L6)
- [ItemRequestSummary.php:6-9](file://app/Filament/Pages/ItemRequestSummary.php#L6-L9)
- [BomBuilder.php:6-8](file://app/Filament/Pages/BomBuilder.php#L6-L8)

**Section sources**
- [BatchRealization.php:5-7](file://app/Filament/Pages/BatchRealization.php#L5-L7)
- [StockCard.php:5-6](file://app/Filament/Pages/StockCard.php#L5-L6)
- [InventoryBalanceSummary.php:5-6](file://app/Filament/Pages/InventoryBalanceSummary.php#L5-L6)
- [ItemRequestSummary.php:6-9](file://app/Filament/Pages/ItemRequestSummary.php#L6-L9)
- [BomBuilder.php:6-8](file://app/Filament/Pages/BomBuilder.php#L6-L8)

## Performance Considerations
- Use eager loading for relationships displayed in tables to prevent N+1 queries.
- Prefer database-side aggregations (e.g., `withSum`, window functions) over PHP loops for totals and running balances.
- Paginate large tables and limit initial dataset size.
- Debounce user inputs (as done in BomBuilder) to reduce Livewire request frequency.
- Cache expensive computations if repeated across requests, invalidating caches on mutations.
- Leverage database indexing for frequently filtered columns (warehouse_id, approval_status, created_at).

[No sources needed since this section provides general guidance]

## Troubleshooting Guide
Common issues and remedies:
- Missing navigation entry: Ensure `$shouldRegisterNavigation` is not set to false unless intentional.
- Blank table: Verify query conditions and filters; check empty state messages for guidance.
- Incorrect running balance: Validate window function partitioning and ordering.
- BomBuilder validation errors: Check cycle detection and self-reference checks before saving.
- Export issues: Confirm CSV encoding and headers; ensure BOM prefix is written for Excel compatibility.
- Item Request Summary filtering: Verify warehouse ID extraction handles both single and multiple selections correctly.
- Responsive layout issues: Check Tailwind CSS compilation and ensure proper viewport meta tags.

**Section sources**
- [Warehouse.php:12](file://app/Filament/Pages/Warehouse.php#L12)
- [StockCard.php:45-52](file://app/Filament/Pages/StockCard.php#L45-L52)
- [BomBuilder.php:455-503](file://app/Filament/Pages/BomBuilder.php#L455-L503)
- [BomBuilder.php:614-670](file://app/Filament/Pages/BomBuilder.php#L614-L670)
- [ItemRequestSummary.php:313-321](file://app/Filament/Pages/ItemRequestSummary.php#L313-L321)

## Conclusion
These Filament pages demonstrate a range of integration patterns:
- Simple table-driven dashboards (BatchRealization, StockCard, InventoryBalanceSummary).
- A rich interactive editor (BomBuilder) combining Livewire state, Blade templating, Alpine.js interactions, and custom CSS.
- A placeholder page (Warehouse) illustrating how to introduce new areas of the admin panel.
- A modern responsive dashboard (ItemRequestSummary) showcasing Tailwind CSS v4 grid layouts, color-coded indicators, and advanced filtering capabilities.

By following the established patterns—declarative navigation metadata, Filament table builders, Blade views, and clear separation of concerns—you can extend the system with new pages that fit seamlessly into the Filament ecosystem. The Item Request Summary page serves as an excellent example of modern responsive design principles applied within the Filament framework.

[No sources needed since this section summarizes without analyzing specific files]

## Appendices

### Creating a New Filament Page
Steps:
1. Create a new class extending `Filament\Pages\Page` under `app/Filament/Pages`.
2. Add navigation metadata (`$navigationGroup`, `$navigationLabel`, `$title`, `$navigationIcon`, `$navigationSort`).
3. If the page needs a table, implement `HasTable` and use `InteractsWithTable`; define the table in a `table(Table $table)` method.
4. Bind a Blade view via `$view = 'filament.pages.your-page';`.
5. Create the corresponding Blade file under `resources/views/filament/pages/your-page.blade.php`.
6. For simple tables, render `$this->table` inside the default panel layout.
7. For complex UI, embed forms, sections, and custom CSS as shown in BomBuilder.
8. For responsive dashboards, utilize Tailwind CSS v4 grid systems and color-coded indicators as demonstrated in ItemRequestSummary.

Example references:
- Simple table page: [StockCard.php:17-31](file://app/Filament/Pages/StockCard.php#L17-L31), [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)
- Complex interactive page: [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42), [bom-builder.blade.php:1-28](file://resources/views/filament/pages/bom-builder.blade.php#L1-L28)
- Responsive dashboard page: [ItemRequestSummary.php:27-48](file://app/Filament/Pages/ItemRequestSummary.php#L27-L48), [item-request-summary.blade.php:14-37](file://resources/views/filament/pages/item-request-summary.blade.php#L14-L37)

**Section sources**
- [StockCard.php:17-31](file://app/Filament/Pages/StockCard.php#L17-L31)
- [stock-card.blade.php:1-4](file://resources/views/filament/pages/stock-card.blade.php#L1-L4)
- [BomBuilder.php:26-42](file://app/Filament/Pages/BomBuilder.php#L26-L42)
- [bom-builder.blade.php:1-28](file://resources/views/filament/pages/bom-builder.blade.php#L1-L28)
- [ItemRequestSummary.php:27-48](file://app/Filament/Pages/ItemRequestSummary.php#L27-L48)
- [item-request-summary.blade.php:14-37](file://resources/views/filament/pages/item-request-summary.blade.php#L14-L37)

### Customizing Existing Pages
Guidance:
- Adjust navigation metadata to change grouping, labels, icons, and sort order.
- Modify table columns, filters, and actions to refine data presentation and workflows.
- Enhance Blade views with additional sections, charts, or layouts while keeping Filament components intact.
- For BomBuilder-like complexity, introduce Livewire state properties and Alpine.js interactions carefully, ensuring debounce and validation strategies are in place.
- For responsive designs, leverage Tailwind CSS v4 grid systems and ensure proper mobile-first approach.

Example references:
- Navigation customization: [BatchRealization.php:23-31](file://app/Filament/Pages/BatchRealization.php#L23-L31)
- Table customization: [InventoryBalanceSummary.php:39-105](file://app/Filament/Pages/InventoryBalanceSummary.php#L39-L105)
- Blade customization: [warehouse.blade.php:1-14](file://resources/views/filament/pages/warehouse.blade.php#L1-L14)
- Responsive design patterns: [item-request-summary.blade.php:14-37](file://resources/views/filament/pages/item-request-summary.blade.php#L14-L37)

**Section sources**
- [BatchRealization.php:23-31](file://app/Filament/Pages/BatchRealization.php#L23-L31)
- [InventoryBalanceSummary.php:39-105](file://app/Filament/Pages/InventoryBalanceSummary.php#L39-L105)
- [warehouse.blade.php:1-14](file://resources/views/filament/pages/warehouse.blade.php#L1-L14)
- [item-request-summary.blade.php:14-37](file://resources/views/filament/pages/item-request-summary.blade.php#L14-L37)