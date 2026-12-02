<?php

namespace Tests\Feature;

use App\Filament\Pages\ItemRequestSettings;
use App\Filament\Pages\ItemRequestSummary;
use App\Filament\Resources\ItemRequests\Pages\EditItemRequest;
use App\Filament\Resources\ItemRequests\Pages\ListItemRequests;
use App\Models\Division;
use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\ItemRequestLine;
use App\Models\ItemRequestSetting;
use App\Models\ProductionBatch;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ItemRequestDivisionSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_settings_page_saves_default_and_division_warehouses(): void
    {
        [$defaultOrigin, $defaultDestination] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();
        $overrideOrigin = Warehouse::factory()->create();
        $overrideDestination = Warehouse::factory()->create();

        Livewire::test(ItemRequestSettings::class)
            ->fillForm([
                'warehouse_id' => $defaultOrigin->getKey(),
                'destination_warehouse_id' => $defaultDestination->getKey(),
                'division_warehouses' => [
                    [
                        'division_id' => (string) $division->getKey(),
                        'warehouse_id' => $overrideOrigin->getKey(),
                        'destination_warehouse_id' => $overrideDestination->getKey(),
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan disimpan');

        $override = ItemRequestSetting::query()
            ->where('division_id', $division->getKey())
            ->first();

        $this->assertNotNull($override);
        $this->assertSame($overrideOrigin->getKey(), $override->warehouse_id);
        $this->assertSame($overrideDestination->getKey(), $override->destination_warehouse_id);
        $this->assertSame($defaultOrigin->getKey(), ItemRequestSetting::current()->warehouse_id);
        $this->assertSame($defaultDestination->getKey(), ItemRequestSetting::current()->destination_warehouse_id);
    }

    public function test_settings_page_rejects_division_override_with_only_one_warehouse(): void
    {
        [$defaultOrigin, $defaultDestination] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();

        Livewire::test(ItemRequestSettings::class)
            ->fillForm([
                'warehouse_id' => $defaultOrigin->getKey(),
                'destination_warehouse_id' => $defaultDestination->getKey(),
                'division_warehouses' => [
                    [
                        'division_id' => (string) $division->getKey(),
                        'warehouse_id' => Warehouse::factory()->create()->getKey(),
                    ],
                ],
            ])
            ->call('save')
            ->assertHasFormErrors();

        $this->assertDatabaseMissing('item_request_settings', [
            'division_id' => $division->getKey(),
        ]);
    }

    public function test_settings_page_rejects_division_override_with_identical_warehouses(): void
    {
        [$defaultOrigin, $defaultDestination] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Livewire::test(ItemRequestSettings::class)
            ->fillForm([
                'warehouse_id' => $defaultOrigin->getKey(),
                'destination_warehouse_id' => $defaultDestination->getKey(),
                'division_warehouses' => [
                    [
                        'division_id' => (string) $division->getKey(),
                        'warehouse_id' => $warehouse->getKey(),
                        'destination_warehouse_id' => $warehouse->getKey(),
                    ],
                ],
            ])
            ->call('save')
            ->assertHasFormErrors();

        $this->assertDatabaseMissing('item_request_settings', [
            'division_id' => $division->getKey(),
        ]);
    }

    public function test_approval_uses_division_specific_warehouse_override(): void
    {
        [$defaultOrigin] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();
        $overrideOrigin = Warehouse::factory()->create();
        $overrideDestination = Warehouse::factory()->create();
        $this->configureDivisionOverride($division, $overrideOrigin, $overrideDestination);

        $item = Item::factory()->create();

        InventoryBalance::factory()->create([
            'warehouse_id' => $overrideOrigin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 10,
        ]);

        $itemRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => $division->getKey(),
        ]);
        $line = ItemRequestLine::factory()->create([
            'item_request_id' => $itemRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 3,
        ]);

        Livewire::test(EditItemRequest::class, ['record' => $itemRequest->getRouteKey()])
            ->callAction('approve', data: ['note' => 'Disetujui untuk produksi'])
            ->assertHasNoActionErrors();

        $itemRequest->refresh();

        $this->assertSame(ItemRequest::STATUS_COMPLETED, $itemRequest->status);
        $this->assertSame($overrideOrigin->getKey(), $itemRequest->warehouse_id);
        $this->assertSame($overrideDestination->getKey(), $itemRequest->destination_warehouse_id);
        $this->assertSame(ItemRequestLine::APPROVAL_APPROVED, $line->fresh()->approval_status);
        $this->assertSame(7.0, $this->onHand($overrideOrigin, $item));
        $this->assertSame(3.0, $this->onHand($overrideDestination, $item));
        $this->assertSame(0.0, $this->onHand($defaultOrigin, $item));
    }

    public function test_approval_falls_back_to_default_warehouses_when_division_has_no_override(): void
    {
        [$defaultOrigin, $defaultDestination] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();

        $item = Item::factory()->create();

        InventoryBalance::factory()->create([
            'warehouse_id' => $defaultOrigin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 10,
        ]);

        $itemRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => $division->getKey(),
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $itemRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 4,
        ]);

        Livewire::test(EditItemRequest::class, ['record' => $itemRequest->getRouteKey()])
            ->callAction('approve', data: ['note' => 'Disetujui untuk produksi'])
            ->assertHasNoActionErrors();

        $itemRequest->refresh();

        $this->assertSame($defaultOrigin->getKey(), $itemRequest->warehouse_id);
        $this->assertSame($defaultDestination->getKey(), $itemRequest->destination_warehouse_id);
        $this->assertSame(6.0, $this->onHand($defaultOrigin, $item));
        $this->assertSame(4.0, $this->onHand($defaultDestination, $item));
    }

    public function test_bulk_approval_groups_the_same_item_per_origin_warehouse(): void
    {
        [$defaultOrigin] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();
        $overrideOrigin = Warehouse::factory()->create();
        $this->configureDivisionOverride($division, $overrideOrigin, Warehouse::factory()->create());

        $item = Item::factory()->create();

        foreach ([$defaultOrigin, $overrideOrigin] as $origin) {
            InventoryBalance::factory()->create([
                'warehouse_id' => $origin->getKey(),
                'item_id' => $item->getKey(),
                'quantity_on_hand' => 5,
            ]);
        }

        $defaultRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => null,
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $defaultRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $divisionRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => $division->getKey(),
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $divisionRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 4,
        ]);

        $component = Livewire::test(ListItemRequests::class)
            ->mountTableBulkAction('approve_selected', [$defaultRequest, $divisionRequest]);

        $action = $component->instance()->getMountedActions()[0];
        $schema = $component->instance()->getSchema('mountedActionSchema'.$action->getNestingIndex());
        $rows = array_values($schema->getComponent('lines')->getItems());

        $this->assertCount(2, $rows);

        $this->assertEqualsCanonicalizing(
            [$defaultOrigin->name, $overrideOrigin->name],
            array_map(fn ($row): mixed => $row->getComponent('origin_display')->getState(), $rows),
        );
    }

    public function test_bulk_approval_transfers_stock_from_each_division_origin(): void
    {
        [$defaultOrigin, $defaultDestination] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();
        $overrideOrigin = Warehouse::factory()->create();
        $overrideDestination = Warehouse::factory()->create();
        $this->configureDivisionOverride($division, $overrideOrigin, $overrideDestination);

        $item = Item::factory()->create();

        foreach ([$defaultOrigin, $overrideOrigin] as $origin) {
            InventoryBalance::factory()->create([
                'warehouse_id' => $origin->getKey(),
                'item_id' => $item->getKey(),
                'quantity_on_hand' => 5,
            ]);
        }

        $defaultRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => null,
        ]);
        $defaultLine = ItemRequestLine::factory()->create([
            'item_request_id' => $defaultRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $divisionRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => $division->getKey(),
        ]);
        $divisionLine = ItemRequestLine::factory()->create([
            'item_request_id' => $divisionRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 4,
        ]);

        Livewire::test(ListItemRequests::class)
            ->callTableBulkAction('approve_selected', [$defaultRequest, $divisionRequest], data: [
                'lines' => [
                    $this->approvalRow($defaultRequest, $defaultLine, quantity: 2),
                    $this->approvalRow($divisionRequest, $divisionLine, quantity: 4),
                ],
            ])
            ->assertNotified('2 permintaan diproses');

        $this->assertSame(ItemRequest::STATUS_COMPLETED, $defaultRequest->fresh()->status);
        $this->assertSame(ItemRequest::STATUS_COMPLETED, $divisionRequest->fresh()->status);

        $this->assertSame($defaultOrigin->getKey(), $defaultRequest->fresh()->warehouse_id);
        $this->assertSame($overrideOrigin->getKey(), $divisionRequest->fresh()->warehouse_id);
        $this->assertSame($overrideDestination->getKey(), $divisionRequest->fresh()->destination_warehouse_id);

        $this->assertSame(3.0, $this->onHand($defaultOrigin, $item));
        $this->assertSame(2.0, $this->onHand($defaultDestination, $item));
        $this->assertSame(1.0, $this->onHand($overrideOrigin, $item));
        $this->assertSame(4.0, $this->onHand($overrideDestination, $item));
    }

    public function test_summary_stock_scope_keeps_using_default_warehouse_when_overrides_exist(): void
    {
        [$defaultOrigin] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();
        $overrideOrigin = Warehouse::factory()->create();
        $this->configureDivisionOverride($division, $overrideOrigin, Warehouse::factory()->create());

        $item = Item::factory()->create();

        InventoryBalance::factory()->create([
            'warehouse_id' => $defaultOrigin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 8,
        ]);

        InventoryBalance::factory()->create([
            'warehouse_id' => $overrideOrigin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 20,
        ]);

        $itemRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => $division->getKey(),
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $itemRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $stats = Livewire::test(ItemRequestSummary::class)
            ->assertOk()
            ->instance()
            ->getSummaryStats();

        $this->assertEquals(8.0, $stats['available_stock']);
    }

    public function test_settings_page_saves_production_batch_for_default_and_division(): void
    {
        [$defaultOrigin, $defaultDestination] = $this->configureDefaultWarehouses();

        $defaultBatch = ProductionBatch::factory()->create();
        $division = Division::factory()->create();
        $overrideOrigin = Warehouse::factory()->create();
        $overrideDestination = Warehouse::factory()->create();
        $divisionBatch = ProductionBatch::factory()->create();

        Livewire::test(ItemRequestSettings::class)
            ->fillForm([
                'warehouse_id' => $defaultOrigin->getKey(),
                'destination_warehouse_id' => $defaultDestination->getKey(),
                'production_batch_id' => $defaultBatch->getKey(),
                'division_warehouses' => [
                    [
                        'division_id' => (string) $division->getKey(),
                        'warehouse_id' => $overrideOrigin->getKey(),
                        'destination_warehouse_id' => $overrideDestination->getKey(),
                        'production_batch_id' => $divisionBatch->getKey(),
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan disimpan');

        $this->assertSame($defaultBatch->getKey(), ItemRequestSetting::current()->production_batch_id);

        $override = ItemRequestSetting::query()
            ->where('division_id', $division->getKey())
            ->first();

        $this->assertNotNull($override);
        $this->assertSame($divisionBatch->getKey(), $override->production_batch_id);
    }

    public function test_approval_records_the_configured_batch_on_transfer_movements(): void
    {
        $batch = ProductionBatch::factory()->create();

        $this->configureDefaultWarehouses($batch);

        $division = Division::factory()->create();

        $item = Item::factory()->create();

        InventoryBalance::factory()->create([
            'warehouse_id' => ItemRequestSetting::current()->warehouse_id,
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 10,
        ]);

        $itemRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => $division->getKey(),
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $itemRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        Livewire::test(EditItemRequest::class, ['record' => $itemRequest->getRouteKey()])
            ->callAction('approve', data: ['note' => 'Disetujui untuk produksi'])
            ->assertHasNoActionErrors();

        $movements = InventoryMovement::query()
            ->where('item_request_id', $itemRequest->getKey())
            ->get();

        $this->assertCount(2, $movements);
        $this->assertSame(
            [$batch->getKey(), $batch->getKey()],
            $movements->pluck('production_batch_id')->all(),
        );
    }

    public function test_approval_rejects_a_cancelled_batch_configured_for_the_division(): void
    {
        [$defaultOrigin] = $this->configureDefaultWarehouses();

        $division = Division::factory()->create();
        $cancelledBatch = ProductionBatch::factory()->create([
            'status' => ProductionBatch::STATUS_CANCELLED,
        ]);
        $this->configureDivisionOverride($division, Warehouse::factory()->create(), Warehouse::factory()->create(), $cancelledBatch);

        $item = Item::factory()->create();

        $itemRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => $division->getKey(),
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $itemRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 1,
        ]);

        Livewire::test(EditItemRequest::class, ['record' => $itemRequest->getRouteKey()])
            ->callAction('approve', data: ['note' => 'Disetujui untuk produksi'])
            ->assertNotified('Permintaan gagal diproses');

        $this->assertSame(ItemRequest::STATUS_PENDING, $itemRequest->fresh()->status);
        $this->assertSame(0, InventoryMovement::query()->count());
        $this->assertSame(0.0, $this->onHand($defaultOrigin, $item));
    }

    public function test_bulk_approval_records_each_division_batch_on_movements(): void
    {
        $defaultBatch = ProductionBatch::factory()->create();

        $this->configureDefaultWarehouses($defaultBatch);

        $division = Division::factory()->create();
        $overrideOrigin = Warehouse::factory()->create();
        $divisionBatch = ProductionBatch::factory()->create();
        $this->configureDivisionOverride($division, $overrideOrigin, Warehouse::factory()->create(), $divisionBatch);

        $item = Item::factory()->create();

        foreach ([ItemRequestSetting::current()->warehouse_id, $overrideOrigin->getKey()] as $originId) {
            InventoryBalance::factory()->create([
                'warehouse_id' => $originId,
                'item_id' => $item->getKey(),
                'quantity_on_hand' => 5,
            ]);
        }

        $defaultRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => null,
        ]);
        $defaultLine = ItemRequestLine::factory()->create([
            'item_request_id' => $defaultRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $divisionRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'division_id' => $division->getKey(),
        ]);
        $divisionLine = ItemRequestLine::factory()->create([
            'item_request_id' => $divisionRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 3,
        ]);

        Livewire::test(ListItemRequests::class)
            ->callTableBulkAction('approve_selected', [$defaultRequest, $divisionRequest], data: [
                'lines' => [
                    $this->approvalRow($defaultRequest, $defaultLine, quantity: 2),
                    $this->approvalRow($divisionRequest, $divisionLine, quantity: 3),
                ],
            ])
            ->assertNotified('2 permintaan diproses');

        $this->assertSame(
            [$defaultBatch->getKey(), $defaultBatch->getKey()],
            InventoryMovement::query()
                ->where('item_request_id', $defaultRequest->getKey())
                ->pluck('production_batch_id')
                ->all(),
        );

        $this->assertSame(
            [$divisionBatch->getKey(), $divisionBatch->getKey()],
            InventoryMovement::query()
                ->where('item_request_id', $divisionRequest->getKey())
                ->pluck('production_batch_id')
                ->all(),
        );
    }

    /**
     * @return array{0: Warehouse, 1: Warehouse}
     */
    private function configureDefaultWarehouses(?ProductionBatch $batch = null): array
    {
        $origin = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        ItemRequestSetting::current()->update([
            'warehouse_id' => $origin->getKey(),
            'destination_warehouse_id' => $destination->getKey(),
            'production_batch_id' => $batch?->getKey(),
        ]);

        return [$origin, $destination];
    }

    private function configureDivisionOverride(
        Division $division,
        Warehouse $origin,
        Warehouse $destination,
        ?ProductionBatch $batch = null,
    ): ItemRequestSetting {
        return ItemRequestSetting::query()->create([
            'division_id' => $division->getKey(),
            'warehouse_id' => $origin->getKey(),
            'destination_warehouse_id' => $destination->getKey(),
            'production_batch_id' => $batch?->getKey(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function approvalRow(ItemRequest $request, ItemRequestLine $line, float $quantity): array
    {
        return [
            'approved' => true,
            'quantity' => $quantity,
            'requested_quantity' => (float) $line->quantity,
            'lines_json' => json_encode([
                [
                    'request_id' => $request->getKey(),
                    'line_id' => $line->getKey(),
                    'quantity' => (float) $line->quantity,
                ],
            ]),
        ];
    }

    private function onHand(Warehouse $warehouse, Item $item): float
    {
        return (float) InventoryBalance::query()
            ->where('warehouse_id', $warehouse->getKey())
            ->where('item_id', $item->getKey())
            ->value('quantity_on_hand');
    }
}
