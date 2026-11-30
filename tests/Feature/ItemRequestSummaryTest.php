<?php

namespace Tests\Feature;

use App\Filament\Pages\ItemRequestSummary;
use App\Models\InventoryBalance;
use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\ItemRequestLine;
use App\Models\ItemRequestSetting;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ItemRequestSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_summary_aggregates_pending_and_approved_quantities_with_origin_stock(): void
    {
        [, , $item] = $this->prepareWarehousesAndItem(originStock: 10, destinationStock: 4);

        $pendingRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $pendingRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 5,
        ]);

        $approvedRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PARTIAL]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $approvedRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 5,
            'approval_status' => ItemRequestLine::APPROVAL_APPROVED,
            'approved_quantity' => 3,
        ]);

        $stats = Livewire::test(ItemRequestSummary::class)
            ->assertOk()
            ->instance()
            ->getSummaryStats();

        $this->assertSame(1, $stats['items']);
        $this->assertEquals(5.0, $stats['pending_quantity']);
        $this->assertEquals(3.0, $stats['approved_quantity']);
        $this->assertEquals(10.0, $stats['available_stock']);
    }

    public function test_warehouse_filter_overrides_stock_scope(): void
    {
        [, $destination, $item] = $this->prepareWarehousesAndItem(originStock: 10, destinationStock: 4);

        $pendingRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $pendingRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $stats = Livewire::test(ItemRequestSummary::class)
            ->filterTable('warehouse_id', [$destination->getKey()])
            ->instance()
            ->getSummaryStats();

        $this->assertEquals(4.0, $stats['available_stock']);
    }

    public function test_date_range_filter_scopes_requested_quantities(): void
    {
        [, , $item] = $this->prepareWarehousesAndItem(originStock: 10, destinationStock: 4);

        $januaryRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'created_at' => '2026-01-10 09:00:00',
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $januaryRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 5,
        ]);

        $februaryRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PARTIAL,
            'created_at' => '2026-02-10 09:00:00',
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $februaryRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 4,
            'approval_status' => ItemRequestLine::APPROVAL_APPROVED,
            'approved_quantity' => 4,
        ]);

        $stats = Livewire::test(ItemRequestSummary::class)
            ->filterTable('request_date', ['from' => '2026-01-01', 'until' => '2026-01-31'])
            ->instance()
            ->getSummaryStats();

        $this->assertSame(1, $stats['items']);
        $this->assertEquals(5.0, $stats['pending_quantity']);
        $this->assertEquals(0.0, $stats['approved_quantity']);
    }

    public function test_summary_ignores_unmapped_request_lines(): void
    {
        $pendingRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $pendingRequest->getKey(),
            'item_id' => null,
            'requested_item_name' => 'Barang belum dipetakan',
            'quantity' => 7,
        ]);

        $stats = Livewire::test(ItemRequestSummary::class)
            ->assertOk()
            ->instance()
            ->getSummaryStats();

        $this->assertSame(0, $stats['items']);
        $this->assertEquals(0.0, $stats['pending_quantity']);
    }

    public function test_page_renders_requested_item_with_decision_and_stock_columns(): void
    {
        [, , $item] = $this->prepareWarehousesAndItem(originStock: 8, destinationStock: 1);

        $pendingRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $pendingRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 6,
        ]);

        Livewire::test(ItemRequestSummary::class)
            ->assertOk()
            ->assertSee('Belum disetujui')
            ->assertSee('Sudah disetujui')
            ->assertSee('Stok tersedia')
            ->assertSee($item->item_name)
            ->assertCanSeeTableRecords([$item]);
    }

    /**
     * @return array{0: Warehouse, 1: Warehouse, 2: Item}
     */
    private function prepareWarehousesAndItem(float $originStock, float $destinationStock): array
    {
        $origin = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        ItemRequestSetting::current()->update([
            'warehouse_id' => $origin->getKey(),
            'destination_warehouse_id' => $destination->getKey(),
        ]);

        $item = Item::factory()->create();

        InventoryBalance::factory()->create([
            'warehouse_id' => $origin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => $originStock,
        ]);

        InventoryBalance::factory()->create([
            'warehouse_id' => $destination->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => $destinationStock,
        ]);

        return [$origin, $destination, $item];
    }
}
