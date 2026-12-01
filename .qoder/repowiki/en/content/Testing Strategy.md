# Testing Strategy

<cite>
**Referenced Files in This Document**
- [phpunit.xml](file://phpunit.xml)
- [TestCase.php](file://tests/TestCase.php)
- [ProductionBatchTest.php](file://tests/Feature/ProductionBatchTest.php)
- [ExternalBarangApiServiceTest.php](file://tests/Feature/ExternalBarangApiServiceTest.php)
- [InventoryBalanceTest.php](file://tests/Feature/InventoryBalanceTest.php)
- [ItemBulkEditTest.php](file://tests/Feature/ItemBulkEditTest.php)
- [UserManagementTest.php](file://tests/Feature/UserManagementTest.php)
- [ItemRequestBulkApprovalTest.php](file://tests/Feature/ItemRequestBulkApprovalTest.php)
- [ItemRequestApprovalTest.php](file://tests/Feature/ItemRequestApprovalTest.php)
- [ItemRequestListFilterTest.php](file://tests/Feature/ItemRequestListFilterTest.php)
- [ItemFactory.php](file://database/factories/ItemFactory.php)
- [ProductionBatchFactory.php](file://database/factories/ProductionBatchFactory.php)
- [ItemResource.php](file://app/Filament/Resources/Items/ItemResource.php)
- [ListItems.php](file://app/Filament/Resources/Items/Pages/ListItems.php)
- [UserResource.php](file://app/Filament/Resources/Users/UserResource.php)
- [ListItemRequests.php](file://app/Filament/Resources/ItemRequests/Pages/ListItemRequests.php)
- [ItemRequestResource.php](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php)
- [ci-cd.yml](file://.github/workflows/ci-cd.yml)
- [SKILL.md](file://.claude/skills/testing-best-practices/SKILL.md)
- [naming.md](file://.claude/skills/testing-best-practices/rules/naming.md)
- [isolation.md](file://.claude/skills/testing-best-practices/rules/isolation.md)
- [test-data.md](file://.claude/skills/testing-best-practices/rules/test-data.md)
- [performance.md](file://.claude/skills/testing-best-practices/rules/performance.md)
</cite>

## Update Summary
**Changes Made**
- Added comprehensive section on user management testing covering CRUD operations, authentication, and authorization
- Enhanced item request workflow testing with bulk approval functionality and complex inventory calculations
- **Updated**: Added detailed coverage of scenarios where bulk approvals can exceed total requested quantities across multiple requests
- Added detailed coverage of list filtering functionality including date range filters and period presets
- Updated architecture overview to include Filament resource testing patterns
- Expanded Livewire integration testing examples with advanced bulk action patterns
- Added new diagrams illustrating user management workflows and item request processing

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
This document defines the testing strategy for RSV Helmet. It explains how feature tests cover user workflows and how unit tests validate business logic. It documents test organization, naming conventions, best practices, mocking strategies, database testing approaches, factory-based test data management, and examples for complex scenarios such as production batch workflows, inventory calculations, external API integrations, bulk editing operations, user management, and item request processing. It also covers performance optimization and continuous integration setup.

The project uses PHPUnit with a clear separation between Feature and Unit testsuites. The repository includes comprehensive skill rules that guide consistency, isolation, data ownership, endpoint coverage, security, and suite performance.

## Project Structure
Tests are organized under `tests/` with two primary suites:
- Feature tests under `tests/Feature/` for end-to-end user workflows, Filament pages, Livewire interactions, bulk editing operations, user management, item request processing, and service orchestration.
- Unit tests under `tests/Unit/` for framework-independent business logic.

Configuration is defined in `phpunit.xml`, which sets environment variables for fast testing (in-memory SQLite, array cache/mail/session drivers, disabled telemetry). The base test class extends Laravel's base test case.

```mermaid
graph TB
A["phpunit.xml<br/>Defines Unit and Feature suites"] --> B["tests/Feature/*<br/>User workflow and UI tests"]
A --> C["tests/Unit/*<br/>Framework-independent logic tests"]
D["tests/TestCase.php<br/>Base test class"] --> B
D --> C
```

**Diagram sources**
- [phpunit.xml:7-14](file://phpunit.xml#L7-L14)
- [TestCase.php:7-10](file://tests/TestCase.php#L7-L10)

**Section sources**
- [phpunit.xml:1-37](file://phpunit.xml#L1-L37)
- [TestCase.php:1-11](file://tests/TestCase.php#L1-L11)

## Core Components
- Test suites: Unit and Feature are explicitly declared and include their directories.
- Base test class: All tests extend the project's base `TestCase`.
- Environment configuration: In-memory SQLite, array mail/cache/session, disabled Pulse/Telescope/Nightwatch to speed up runs.
- Skill rules: Naming, assertions, endpoint coverage, test data, isolation, security, and performance rules provide consistent standards.

Key responsibilities:
- Feature tests assert observable behavior through HTTP/Livewire/Filament interactions, bulk editing operations, user management workflows, item request processing, and database state changes.
- Unit tests focus on pure logic without booting the application.

**Section sources**
- [phpunit.xml:7-35](file://phpunit.xml#L7-L35)
- [SKILL.md:9-33](file://.claude/skills/testing-best-practices/SKILL.md#L9-L33)

## Architecture Overview
The testing architecture follows a layered approach:
- Tests interact with the application via HTTP endpoints, Livewire components, Filament resources and bulk actions, or direct service calls.
- External dependencies are isolated using fakes and mocks.
- Database interactions use real queries against an in-memory SQLite database.
- Factories generate deterministic, minimal test data.
- User management and item request workflows are tested through Filament's complete resource system including forms, tables, actions, and bulk operations.

```mermaid
graph TB
subgraph "Tests"
FT["Feature Tests"]
UT["Unit Tests"]
end
subgraph "Application"
UI["Filament Pages / Livewire"]
RM["Resources & Actions"]
BA["Bulk Actions"]
SVC["Services"]
DB["Database (SQLite :memory:)"]
end
subgraph "External"
HTTP["HTTP Client"]
end
FT --> UI
FT --> RM
FT --> BA
FT --> SVC
UT --> SVC
UI --> DB
RM --> DB
BA --> DB
SVC --> DB
SVC --> HTTP
FT -.->|Fakes/Mocks| HTTP
```

[No sources needed since this diagram shows conceptual workflow, not actual code structure]

## Detailed Component Analysis

### Production Batch Workflow Tests
These tests validate end-to-end production batch creation, requirement calculation, raw material explosion, stock shortage computation, and Filament page rendering and actions. They exercise:
- Requirement aggregation from item components.
- Recalculation updates and removal of obsolete materials.
- Shortage calculation based on stock on hand.
- Cycle prevention in item composition.
- Filament page rendering and export functionality.
- Starting and finishing batches via Livewire actions.
- Adding products and components through relation managers.
- Raw material explosion to leaf items.

```mermaid
sequenceDiagram
participant T as "ProductionBatchTest"
participant FW as "Filament/Livewire"
participant S as "BatchRequirementService"
participant E as "BomExplosionService"
participant DB as "Database"
T->>DB : Create Item, ItemComponent, Warehouse, InventoryBalance
T->>FW : Create ProductionBatch via Filament
T->>S : recalculate(batch)
S->>DB : Read components and balances
S-->>T : Updated material requirements
T->>E : rawMaterials(batch)
E->>DB : Explode BOM to leaf items
E-->>T : Leaf raw materials with shortages
T->>FW : Render pages and assert CSV export
```

**Diagram sources**
- [ProductionBatchTest.php:40-142](file://tests/Feature/ProductionBatchTest.php#L40-L142)
- [ProductionBatchTest.php:339-409](file://tests/Feature/ProductionBatchTest.php#L339-L409)
- [ProductionBatchTest.php:245-284](file://tests/Feature/ProductionBatchTest.php#L245-L284)

**Section sources**
- [ProductionBatchTest.php:40-142](file://tests/Feature/ProductionBatchTest.php#L40-L142)
- [ProductionBatchTest.php:159-243](file://tests/Feature/ProductionBatchTest.php#L159-L243)
- [ProductionBatchTest.php:245-337](file://tests/Feature/ProductionBatchTest.php#L245-L337)
- [ProductionBatchTest.php:339-478](file://tests/Feature/ProductionBatchTest.php#L339-L478)

### User Management Testing
Comprehensive test coverage validates user administration functionality through Filament resources and Livewire components. The UserManagementTest covers:
- User list page rendering with existing users.
- User creation through Filament forms with proper validation.
- Password confirmation requirements during user creation.
- User editing without changing passwords.
- Password replacement during user editing.
- Authorization preventing self-deletion.
- Profile page rendering and navigation.
- Profile updates without password changes.
- Profile password changes with current password verification.

```mermaid
sequenceDiagram
participant T as "UserManagementTest"
participant FR as "Filament Resource"
participant LW as "Livewire"
participant DB as "Database"
T->>FR : Test ListUsers page
FR->>DB : Query existing users
DB-->>FR : User records
FR-->>T : Rendered user list
T->>LW : CreateUser form interaction
LW->>DB : Create user with validation
DB-->>LW : Persisted user record
LW-->>T : Success notification
T->>LW : EditUser form interaction
LW->>DB : Update user without password change
DB-->>LW : Updated user record
LW-->>T : Verify unchanged password
```

**Diagram sources**
- [UserManagementTest.php:27-52](file://tests/Feature/UserManagementTest.php#L27-L52)
- [UserManagementTest.php:69-98](file://tests/Feature/UserManagementTest.php#L69-L98)
- [UserResource.php:40-85](file://app/Filament/Resources/Users/UserResource.php#L40-L85)

**Section sources**
- [UserManagementTest.php:27-34](file://tests/Feature/UserManagementTest.php#L27-L34)
- [UserManagementTest.php:36-52](file://tests/Feature/UserManagementTest.php#L36-L52)
- [UserManagementTest.php:54-67](file://tests/Feature/UserManagementTest.php#L54-L67)
- [UserManagementTest.php:69-83](file://tests/Feature/UserManagementTest.php#L69-L83)
- [UserManagementTest.php:85-98](file://tests/Feature/UserManagementTest.php#L85-L98)
- [UserManagementTest.php:100-104](file://tests/Feature/UserManagementTest.php#L100-L104)
- [UserManagementTest.php:106-119](file://tests/Feature/UserManagementTest.php#L106-L119)
- [UserManagementTest.php:121-151](file://tests/Feature/UserManagementTest.php#L121-L151)
- [UserResource.php:40-85](file://app/Filament/Resources/Users/UserResource.php#L40-L85)
- [UserResource.php:87-118](file://app/Filament/Resources/Users/UserResource.php#L87-L118)

### Item Request Bulk Approval Testing
Extensive test coverage validates complex item request approval workflows with bulk operations, inventory calculations, and state management. The ItemRequestBulkApprovalTest covers:
- Processing multiple pending requests simultaneously.
- Skipping records without submitted decisions.
- Combining same items across selected requests.
- Distributing grouped quantities across requests chronologically.
- **Updated**: Handling scenarios where approvals can exceed total requested quantities across multiple requests.
- Reporting partial failures when some requests cannot be processed.
- Inventory balance updates and movement tracking.
- Request status transitions (pending → completed/partial/rejected).

```mermaid
sequenceDiagram
participant T as "ItemRequestBulkApprovalTest"
participant LW as "Livewire"
participant BA as "BulkAction"
participant SVC as "ItemRequestService"
participant DB as "Database"
T->>DB : Create warehouses, items, balances, requests
T->>LW : Test ListItemRequests component
LW->>BA : Call approve_selected bulk action
BA->>SVC : Process approvals with distributed quantities
SVC->>DB : Update request statuses and inventory
DB-->>SVC : Updated records
SVC-->>BA : Processing results
BA-->>LW : Success notifications
LW-->>T : Assert status changes and inventory movements
```

**Diagram sources**
- [ItemRequestBulkApprovalTest.php:29-78](file://tests/Feature/ItemRequestBulkApprovalTest.php#L29-L78)
- [ItemRequestBulkApprovalTest.php:120-167](file://tests/Feature/ItemRequestBulkApprovalTest.php#L120-L167)
- [ItemRequestResource.php:376-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L376-L446)

**Section sources**
- [ItemRequestBulkApprovalTest.php:29-78](file://tests/Feature/ItemRequestBulkApprovalTest.php#L29-L78)
- [ItemRequestBulkApprovalTest.php:80-118](file://tests/Feature/ItemRequestBulkApprovalTest.php#L80-L118)
- [ItemRequestBulkApprovalTest.php:120-167](file://tests/Feature/ItemRequestBulkApprovalTest.php#L120-L167)
- [ItemRequestBulkApprovalTest.php:169-224](file://tests/Feature/ItemRequestBulkApprovalTest.php#L169-L224)
- [ItemRequestBulkApprovalTest.php:226-281](file://tests/Feature/ItemRequestBulkApprovalTest.php#L226-L281)
- [ItemRequestBulkApprovalTest.php:283-330](file://tests/Feature/ItemRequestBulkApprovalTest.php#L283-L330)
- [ItemRequestResource.php:376-446](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L376-L446)

### Excess Quantity Approval Scenarios
**New** The bulk approval system now supports scenarios where the approved quantity can exceed the total requested quantity across multiple requests. This behavior is validated by comprehensive test coverage that ensures:

- When approving multiple requests for the same item, the total approved quantity can exceed the sum of individual requested quantities.
- Excess quantities are distributed to the last request in chronological order.
- Inventory movements accurately reflect the approved quantities even when they exceed original requests.
- Request statuses are properly updated based on the final approved amounts.

```mermaid
flowchart TD
Start(["Excess Quantity Approval"]) --> Setup["Create Multiple Requests for Same Item"]
Setup --> ApproveExcess["Approve Total > Sum of Requests"]
ApproveExcess --> Distribute["Distribute Excess to Last Request"]
Distribute --> Validate["Validate Inventory Movements"]
Validate --> StatusUpdate["Update Request Statuses"]
StatusUpdate --> End(["Complete"])
```

**Diagram sources**
- [ItemRequestBulkApprovalTest.php:226-281](file://tests/Feature/ItemRequestBulkApprovalTest.php#L226-L281)
- [ItemRequestResource.php:740-765](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L740-L765)

**Section sources**
- [ItemRequestBulkApprovalTest.php:226-281](file://tests/Feature/ItemRequestBulkApprovalTest.php#L226-L281)
- [ItemRequestResource.php:740-765](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L740-L765)

### List Filtering Functionality Testing
Comprehensive test coverage validates advanced filtering capabilities for item request lists. The ItemRequestListFilterTest covers:
- Date range filtering with specific date boundaries.
- Open-ended date ranges accepting only start or end dates.
- Period preset filters using relative dates (today, last 7 days, etc.).
- Filter availability and bulk action exposure on list pages.

```mermaid
flowchart TD
Start(["List Filter Test"]) --> Setup["Create Item Requests with different dates"]
Setup --> DateRange["Test Date Range Filter"]
DateRange --> OpenEnded["Test Open-Ended Date Range"]
OpenEnded --> PeriodPreset["Test Period Preset Filters"]
PeriodPreset --> Availability["Verify Filter Availability"]
Availability --> End(["Done"])
```

**Diagram sources**
- [ItemRequestListFilterTest.php:23-32](file://tests/Feature/ItemRequestListFilterTest.php#L23-L32)
- [ItemRequestListFilterTest.php:34-43](file://tests/Feature/ItemRequestListFilterTest.php#L34-L43)
- [ItemRequestListFilterTest.php:45-54](file://tests/Feature/ItemRequestListFilterTest.php#L45-L54)
- [ItemRequestResource.php:219-256](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L219-L256)

**Section sources**
- [ItemRequestListFilterTest.php:23-32](file://tests/Feature/ItemRequestListFilterTest.php#L23-L32)
- [ItemRequestListFilterTest.php:34-43](file://tests/Feature/ItemRequestListFilterTest.php#L34-L43)
- [ItemRequestListFilterTest.php:45-54](file://tests/Feature/ItemRequestListFilterTest.php#L45-L54)
- [ItemRequestListFilterTest.php:56-62](file://tests/Feature/ItemRequestListFilterTest.php#L56-L62)
- [ItemRequestResource.php:219-256](file://app/Filament/Resources/ItemRequests/ItemRequestResource.php#L219-L256)

### Bulk Editing Functionality Tests
Comprehensive test coverage for bulk editing functionality validates Filament table bulk actions and Livewire integration. The ItemBulkEditTest covers:
- Bulk updating master data (item type, category, brand, division) across multiple selected items.
- Selective field updates where unchecked fields remain unchanged.
- Clearing master data values by setting them to null.
- Validation requirements ensuring required fields are properly validated.
- User authentication and authorization for bulk operations.

```mermaid
sequenceDiagram
participant T as "ItemBulkEditTest"
participant LW as "Livewire"
participant BA as "BulkAction"
participant DB as "Database"
T->>DB : Create Items, Master Data (Type, Category, Brand, Division)
T->>LW : Test ListItems component
LW->>BA : Call bulkEditMasterData action
BA->>DB : Update selected items with master data
DB-->>BA : Updated records
BA-->>LW : Success notification
LW-->>T : Assert no form errors and notifications
T->>DB : Verify updated records and unchanged records
```

**Diagram sources**
- [ItemBulkEditTest.php:27-67](file://tests/Feature/ItemBulkEditTest.php#L27-L67)
- [ItemResource.php:290-380](file://app/Filament/Resources/Items/ItemResource.php#L290-L380)

**Section sources**
- [ItemBulkEditTest.php:27-67](file://tests/Feature/ItemBulkEditTest.php#L27-L67)
- [ItemBulkEditTest.php:69-87](file://tests/Feature/ItemBulkEditTest.php#L69-L87)
- [ItemBulkEditTest.php:89-113](file://tests/Feature/ItemBulkEditTest.php#L89-L113)
- [ItemBulkEditTest.php:115-129](file://tests/Feature/ItemBulkEditTest.php#L115-L129)
- [ItemResource.php:290-380](file://app/Filament/Resources/Items/ItemResource.php#L290-L380)

### External API Integration Tests
These tests verify the external barang API service by faking HTTP responses for list, detail, variant recap, available variants, and ping endpoints. They ensure:
- Correct parsing of response payloads.
- Handling of missing records.
- Aggregation and transformation of variant data.
- Reachability checks.

```mermaid
sequenceDiagram
participant T as "ExternalBarangApiServiceTest"
participant H as "Http Fake"
participant S as "ExternalBarangApiService"
T->>H : fake("http : //localhost : 8000/api/public/barang*")
T->>S : getBarangList(params)
S->>H : GET barang list
H-->>S : {data, meta}
S-->>T : parsed result
T->>H : fake(detail endpoint)
T->>S : getBarangDetail(code)
S->>H : GET barang detail
H-->>S : {id, kodeBarang, status} or 404
S-->>T : record or null
T->>H : fake(rekap-variant)
T->>S : fetchAvailableVariants()
S->>H : GET rekap-variant
H-->>S : aggregated variants
S-->>T : unique variants
```

**Diagram sources**
- [ExternalBarangApiServiceTest.php:11-49](file://tests/Feature/ExternalBarangApiServiceTest.php#L11-L49)
- [ExternalBarangApiServiceTest.php:51-73](file://tests/Feature/ExternalBarangApiServiceTest.php#L51-L73)
- [ExternalBarangApiServiceTest.php:75-139](file://tests/Feature/ExternalBarangApiServiceTest.php#L75-L139)
- [ExternalBarangApiServiceTest.php:141-149](file://tests/Feature/ExternalBarangApiServiceTest.php#L141-L149)

**Section sources**
- [ExternalBarangApiServiceTest.php:11-49](file://tests/Feature/ExternalBarangApiServiceTest.php#L11-L49)
- [ExternalBarangApiServiceTest.php:51-73](file://tests/Feature/ExternalBarangApiServiceTest.php#L51-L73)
- [ExternalBarangApiServiceTest.php:75-139](file://tests/Feature/ExternalBarangApiServiceTest.php#L75-L139)
- [ExternalBarangApiServiceTest.php:141-149](file://tests/Feature/ExternalBarangApiServiceTest.php#L141-L149)

### Inventory Balance and Filament Resource Tests
These tests validate Filament resources and Livewire interactions for warehouses and inventory balances:
- Navigation grouping and resource placement.
- Indonesian labels and form rendering.
- Summary totals across warehouses and filtering by warehouse/category/stock status.
- Creation and editing of warehouses and inventory balances.
- Uniqueness constraints and formatted display values.
- Stock status calculation.

```mermaid
flowchart TD
Start(["Inventory Balance Test"]) --> Setup["Create Item, Warehouses, Balances via Factories"]
Setup --> Render["Render Filament Pages and Livewire Tables"]
Render --> Filter["Filter by Warehouse, Category, Stock Status"]
Filter --> AssertTotals["Assert Totals and Visibility"]
AssertTotals --> CRUD["Create/Edit Inventory Balance"]
CRUD --> Validate["Assert Constraints and Formatting"]
Validate --> Status["Assert Stock Status Calculation"]
Status --> End(["Done"])
```

**Diagram sources**
- [InventoryBalanceTest.php:31-66](file://tests/Feature/InventoryBalanceTest.php#L31-L66)
- [InventoryBalanceTest.php:68-138](file://tests/Feature/InventoryBalanceTest.php#L68-L138)
- [InventoryBalanceTest.php:140-222](file://tests/Feature/InventoryBalanceTest.php#L140-L222)
- [InventoryBalanceTest.php:224-242](file://tests/Feature/InventoryBalanceTest.php#L224-L242)

**Section sources**
- [InventoryBalanceTest.php:31-66](file://tests/Feature/InventoryBalanceTest.php#L31-L66)
- [InventoryBalanceTest.php:68-138](file://tests/Feature/InventoryBalanceTest.php#L68-L138)
- [InventoryBalanceTest.php:140-222](file://tests/Feature/InventoryBalanceTest.php#L140-L222)
- [InventoryBalanceTest.php:224-242](file://tests/Feature/InventoryBalanceTest.php#L224-L242)

### Test Data Management Using Factories
Factories encapsulate model construction and relationships:
- `ItemFactory` provides default attributes and helper states like `withCategory`, `withBrand`, `withDivision`, `variantOf`, and `parent`.
- `ProductionBatchFactory` generates batch codes, statuses, and related warehouses.

Best practices applied:
- Use `create()` when persistence is required; use `make()` otherwise.
- Prefer named factory states over raw attribute arrays for readability.
- Keep factories focused on defaults and reusable states.

```mermaid
classDiagram
class ItemFactory {
+definition()
+withCategory(category)
+withBrand(brand)
+withDivision(division)
+variantOf(parent)
+parent()
}
class ProductionBatchFactory {
+definition()
}
ItemFactory --> ItemTypeFactory : "uses"
ItemFactory --> UomFactory : "uses"
ProductionBatchFactory --> WarehouseFactory : "uses"
```

**Diagram sources**
- [ItemFactory.php:24-88](file://database/factories/ItemFactory.php#L24-L88)
- [ProductionBatchFactory.php:20-31](file://database/factories/ProductionBatchFactory.php#L20-L31)

**Section sources**
- [ItemFactory.php:24-88](file://database/factories/ItemFactory.php#L24-L88)
- [ProductionBatchFactory.php:20-31](file://database/factories/ProductionBatchFactory.php#L20-L31)
- [test-data.md:1-32](file://.claude/skills/testing-best-practices/rules/test-data.md#L1-L32)

### Mocking Strategies for External Dependencies
Guidelines:
- Use framework fakes for facades (events, queues, mail, notifications, storage, HTTP client, time, sleep).
- Prefer developer-defined fakes for application services when available.
- Use mocks only for container-resolved contracts that leave the process or are nondeterministic.
- For outbound HTTP, call `Http::preventStrayRequests()` and fake exact endpoints.
- Freeze time or travel to specific dates; avoid global Carbon test hooks.
- Run real queries against the test database; do not mock the query builder.

Examples in the repository:
- External API service tests fake HTTP endpoints and assert parsed results.
- Production batch tests use real database interactions and service calls.
- Bulk editing tests use real database interactions through Livewire components.
- User management tests use real database interactions for authentication and authorization.
- Item request tests use real database interactions for complex inventory calculations.

**Section sources**
- [isolation.md:5-52](file://.claude/skills/testing-best-practices/rules/isolation.md#L5-L52)
- [ExternalBarangApiServiceTest.php:11-49](file://tests/Feature/ExternalBarangApiServiceTest.php#L11-L49)

### Database Testing Approaches
- Use `RefreshDatabase` trait for tests requiring migrations and seed-like setup.
- Prefer in-memory SQLite configured in `phpunit.xml`.
- Assert application behavior caused by schema (e.g., uniqueness constraints), not engine internals.
- Avoid mocking the query builder; assert real records and serialized model shapes when necessary.

Evidence:
- `ProductionBatchTest`, `InventoryBalanceTest`, `ItemBulkEditTest`, `UserManagementTest`, `ItemRequestBulkApprovalTest`, `ItemRequestApprovalTest`, and `ItemRequestListFilterTest` use `RefreshDatabase`.
- `phpunit.xml` configures SQLite in memory.

**Section sources**
- [ProductionBatchTest.php:29-38](file://tests/Feature/ProductionBatchTest.php#L29-L38)
- [InventoryBalanceTest.php:20-29](file://tests/Feature/InventoryBalanceTest.php#L20-L29)
- [ItemBulkEditTest.php:18-25](file://tests/Feature/ItemBulkEditTest.php#L18-L25)
- [UserManagementTest.php:18-25](file://tests/Feature/UserManagementTest.php#L18-L25)
- [ItemRequestBulkApprovalTest.php:18-27](file://tests/Feature/ItemRequestBulkApprovalTest.php#L18-L27)
- [ItemRequestApprovalTest.php:22-24](file://tests/Feature/ItemRequestApprovalTest.php#L22-L24)
- [ItemRequestListFilterTest.php:14-21](file://tests/Feature/ItemRequestListFilterTest.php#L14-L21)
- [phpunit.xml:20-35](file://phpunit.xml#L20-L35)
- [isolation.md:47-52](file://.claude/skills/testing-best-practices/rules/isolation.md#L47-L52)

### Complex Scenarios: Production Batch Workflows, Inventory Calculations, External APIs, Bulk Operations, User Management, Item Requests
- Production batch workflows: requirement aggregation, recalculation, cycle prevention, raw material explosion, and Filament page actions are covered comprehensively.
- Inventory calculations: stock totals across warehouses, filtering, uniqueness constraints, and stock status calculation are validated.
- External API integrations: HTTP fakes cover list/detail/recap/variants/ping endpoints with precise endpoint matching.
- Bulk editing operations: comprehensive validation of Filament bulk actions, selective field updates, validation requirements, and database state changes are thoroughly tested.
- User management workflows: complete CRUD operations, authentication, authorization, password handling, and profile management are extensively tested.
- Item request processing: complex approval workflows with bulk operations, inventory distribution, chronological processing, partial fulfillment scenarios, and **updated**: excess quantity distribution across multiple requests are comprehensively validated.

**Section sources**
- [ProductionBatchTest.php:40-142](file://tests/Feature/ProductionBatchTest.php#L40-L142)
- [ProductionBatchTest.php:339-409](file://tests/Feature/ProductionBatchTest.php#L339-L409)
- [InventoryBalanceTest.php:68-138](file://tests/Feature/InventoryBalanceTest.php#L68-L138)
- [ExternalBarangApiServiceTest.php:11-149](file://tests/Feature/ExternalBarangApiServiceTest.php#L11-L149)
- [ItemBulkEditTest.php:27-129](file://tests/Feature/ItemBulkEditTest.php#L27-L129)
- [UserManagementTest.php:27-151](file://tests/Feature/UserManagementTest.php#L27-L151)
- [ItemRequestBulkApprovalTest.php:29-330](file://tests/Feature/ItemRequestBulkApprovalTest.php#L29-L330)
- [ItemRequestApprovalTest.php:43-200](file://tests/Feature/ItemRequestApprovalTest.php#L43-L200)
- [ItemRequestListFilterTest.php:23-62](file://tests/Feature/ItemRequestListFilterTest.php#L23-L62)

## Dependency Analysis
The test suite depends on:
- Laravel testing infrastructure (PHPUnit, Livewire, Filament).
- Factories for deterministic data generation.
- Fakes for HTTP and other external dependencies.
- In-memory SQLite for fast, isolated database operations.

```mermaid
graph LR
PT["ProductionBatchTest"] --> BF["BatchRequirementService"]
PT --> EF["BomExplosionService"]
PT --> DB["Database"]
PT --> FW["Filament/Livewire"]
IB["InventoryBalanceTest"] --> FW
IB --> DB
IBE["ItemBulkEditTest"] --> LW["Livewire"]
IBE --> BA["BulkActions"]
IBE --> DB
EB["ExternalBarangApiServiceTest"] --> HC["Http Fake"]
EB --> ES["ExternalBarangApiService"]
UM["UserManagementTest"] --> UR["UserResource"]
UM --> LW
UM --> DB
IRA["ItemRequestBulkApprovalTest"] --> IR["ItemRequestResource"]
IRA --> LW
IRA --> DB
IAR["ItemRequestApprovalTest"] --> IR
IAR --> LW
IAR --> DB
ILF["ItemRequestListFilterTest"] --> IR
ILF --> LW
ILF --> DB
```

**Diagram sources**
- [ProductionBatchTest.php:40-142](file://tests/Feature/ProductionBatchTest.php#L40-L142)
- [InventoryBalanceTest.php:31-66](file://tests/Feature/InventoryBalanceTest.php#L31-L66)
- [ItemBulkEditTest.php:27-67](file://tests/Feature/ItemBulkEditTest.php#L27-L67)
- [ExternalBarangApiServiceTest.php:11-49](file://tests/Feature/ExternalBarangApiServiceTest.php#L11-L49)
- [UserManagementTest.php:27-151](file://tests/Feature/UserManagementTest.php#L27-L151)
- [ItemRequestBulkApprovalTest.php:29-330](file://tests/Feature/ItemRequestBulkApprovalTest.php#L29-L330)
- [ItemRequestApprovalTest.php:43-200](file://tests/Feature/ItemRequestApprovalTest.php#L43-L200)
- [ItemRequestListFilterTest.php:23-62](file://tests/Feature/ItemRequestListFilterTest.php#L23-L62)

**Section sources**
- [ProductionBatchTest.php:40-142](file://tests/Feature/ProductionBatchTest.php#L40-L142)
- [InventoryBalanceTest.php:31-66](file://tests/Feature/InventoryBalanceTest.php#L31-L66)
- [ItemBulkEditTest.php:27-67](file://tests/Feature/ItemBulkEditTest.php#L27-L67)
- [ExternalBarangApiServiceTest.php:11-49](file://tests/Feature/ExternalBarangApiServiceTest.php#L11-L49)
- [UserManagementTest.php:27-151](file://tests/Feature/UserManagementTest.php#L27-L151)
- [ItemRequestBulkApprovalTest.php:29-330](file://tests/Feature/ItemRequestBulkApprovalTest.php#L29-L330)
- [ItemRequestApprovalTest.php:43-200](file://tests/Feature/ItemRequestApprovalTest.php#L43-L200)
- [ItemRequestListFilterTest.php:23-62](file://tests/Feature/ItemRequestListFilterTest.php#L23-L62)

## Performance Considerations
Recommended settings and practices:
- Set `BCRYPT_ROUNDS=4` in `.env.testing` or `phpunit.xml` to reduce hashing overhead.
- Disable Xdebug and pcov unless coverage is required.
- Disable packages that perform work on every request (Pulse, Telescope, Nightwatch).
- Use `WithCachedConfig` and `WithCachedRoutes` traits to avoid parsing configuration and routes per test.
- Call `withoutVite()` or `withoutMix()` to skip asset resolution.
- Global fakes in base `TestCase`: `Http::preventStrayRequests()`, `Sleep::fake(syncWithCarbon: true)`, `Exceptions::fake()`.
- Parallel execution with `php artisan test --parallel`; ensure tests are independent and do not share files, cache keys, or queues.
- Identify slow tests using `php artisan test --profile`.

Current configuration highlights:
- `phpunit.xml` disables Pulse, Telescope, and Nightwatch.
- CI runs tests with compact output and in-memory SQLite.

**Section sources**
- [performance.md:10-47](file://.claude/skills/testing-best-practices/rules/performance.md#L10-L47)
- [phpunit.xml:20-35](file://phpunit.xml#L20-L35)

## Troubleshooting Guide
Common issues and resolutions:
- Network requests reaching the internet: Ensure `Http::preventStrayRequests()` is active and all external endpoints are faked precisely.
- Slow login flows: Verify `BCRYPT_ROUNDS=4` is set in the test environment.
- Sleep/backoff delays: Use `Sleep::fake(syncWithCarbon: true)` globally or locally.
- Flaky parallel tests: Confirm each test creates its own data, does not depend on run order, and avoids shared resources.
- Unexpected exceptions reported externally: Enable `Exceptions::fake()` to capture and assert exception handling without side effects.
- Misleading failures due to broad fakes: Replace wildcard fakes with exact endpoint matches.
- Bulk action validation failures: Ensure proper form field validation and check that required fields are provided in bulk operations.
- User management test failures: Verify authentication setup and password hashing configuration.
- Item request processing issues: Check warehouse configuration and inventory balance setup in test data.
- Filter functionality problems: Ensure proper date formatting and timezone handling in filter tests.
- **Updated**: Excess quantity approval issues: Verify that the distribution logic correctly handles cases where approved quantities exceed total requested quantities across multiple requests.

**Section sources**
- [isolation.md:16-46](file://.claude/skills/testing-best-practices/rules/isolation.md#L16-L46)
- [performance.md:18-47](file://.claude/skills/testing-best-practices/rules/performance.md#L18-L47)

## Conclusion
RSV Helmet's testing strategy emphasizes observable behavior, strict isolation, and deterministic data. Feature tests validate user workflows through Filament and Livewire, including comprehensive bulk editing operations, user management workflows, item request processing with complex approval scenarios including excess quantity distribution, and advanced filtering capabilities, while unit tests focus on framework-independent logic. External dependencies are isolated using fakes and mocks, and databases are tested with real queries against an in-memory SQLite instance. Factories provide clean, readable test data. Performance optimizations and CI automation ensure fast, reliable feedback loops. Following the established naming, assertion, and isolation rules will keep the suite maintainable and effective.

The addition of comprehensive test coverage for user management, item request bulk approval including scenarios where approvals can exceed total requested quantities, and list filtering demonstrates the robustness of the testing approach, validating complex user workflows that involve multiple database operations, validation rules, authentication and authorization, inventory calculations, and sophisticated user interface interactions through Filament's complete resource system including forms, tables, actions, bulk operations, and filtering capabilities.