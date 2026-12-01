<?php

namespace Tests\Feature;

use App\Filament\Resources\ItemRequests\Pages\ListItemRequests;
use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\ItemRequestLine;
use App\Models\ItemRequestSetting;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ItemRequestBulkApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_bulk_approval_processes_selected_pending_requests(): void
    {
        [$origin, $destination] = $this->prepareWarehouses();

        $firstItem = Item::factory()->create();
        $secondItem = Item::factory()->create();

        foreach ([$firstItem, $secondItem] as $item) {
            InventoryBalance::factory()->create([
                'warehouse_id' => $origin->getKey(),
                'item_id' => $item->getKey(),
                'quantity_on_hand' => 10,
            ]);
        }

        $firstRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        $firstLine = ItemRequestLine::factory()->create([
            'item_request_id' => $firstRequest->getKey(),
            'item_id' => $firstItem->getKey(),
            'quantity' => 3,
        ]);

        $secondRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        $secondLine = ItemRequestLine::factory()->create([
            'item_request_id' => $secondRequest->getKey(),
            'item_id' => $secondItem->getKey(),
            'quantity' => 4,
        ]);

        Livewire::test(ListItemRequests::class)
            ->callTableBulkAction('approve_selected', [$firstRequest, $secondRequest], data: [
                'lines' => [
                    $this->approvalRow($firstRequest, $firstLine, approved: true, quantity: 3),
                    $this->approvalRow($secondRequest, $secondLine, approved: true, quantity: 4),
                ],
            ])
            ->assertNotified('2 permintaan diproses');

        $this->assertSame(ItemRequest::STATUS_COMPLETED, $firstRequest->fresh()->status);
        $this->assertSame(ItemRequest::STATUS_COMPLETED, $secondRequest->fresh()->status);
        $this->assertSame(ItemRequestLine::APPROVAL_APPROVED, $firstLine->fresh()->approval_status);
        $this->assertSame(ItemRequestLine::APPROVAL_APPROVED, $secondLine->fresh()->approval_status);

        $this->assertSame(7.0, $this->onHand($origin, $firstItem));
        $this->assertSame(6.0, $this->onHand($origin, $secondItem));
        $this->assertSame(3.0, $this->onHand($destination, $firstItem));
        $this->assertSame(4.0, $this->onHand($destination, $secondItem));

        $this->assertSame(4, InventoryMovement::query()->count());
    }

    public function test_bulk_approval_skips_records_without_submitted_decisions(): void
    {
        [$origin] = $this->prepareWarehouses();

        $item = Item::factory()->create();
        InventoryBalance::factory()->create([
            'warehouse_id' => $origin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 10,
        ]);

        $pendingRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        $pendingLine = ItemRequestLine::factory()->create([
            'item_request_id' => $pendingRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $completedRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_COMPLETED]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $completedRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
            'approval_status' => ItemRequestLine::APPROVAL_APPROVED,
            'approved_quantity' => 2,
        ]);

        Livewire::test(ListItemRequests::class)
            ->callTableBulkAction('approve_selected', [$pendingRequest, $completedRequest], data: [
                'lines' => [
                    $this->approvalRow($pendingRequest, $pendingLine, approved: true, quantity: 2),
                ],
            ])
            ->assertNotified('1 permintaan diproses');

        $this->assertSame(ItemRequest::STATUS_COMPLETED, $pendingRequest->fresh()->status);
        $this->assertSame(ItemRequest::STATUS_COMPLETED, $completedRequest->fresh()->status);
        $this->assertSame(8.0, $this->onHand($origin, $item));
    }

    public function test_bulk_approval_combines_same_item_across_selected_requests(): void
    {
        [$origin] = $this->prepareWarehouses();

        $item = Item::factory()->create();
        InventoryBalance::factory()->create([
            'warehouse_id' => $origin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 6,
        ]);

        $firstRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'created_at' => now()->subDays(2),
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $firstRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 5,
        ]);

        $secondRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'created_at' => now()->subDay(),
        ]);
        ItemRequestLine::factory()->create([
            'item_request_id' => $secondRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 5,
        ]);

        $component = Livewire::test(ListItemRequests::class)
            ->mountTableBulkAction('approve_selected', [$firstRequest, $secondRequest]);

        $action = $component->instance()->getMountedActions()[0];
        $schema = $component->instance()->getSchema('mountedActionSchema'.$action->getNestingIndex());
        $items = array_values($schema->getComponent('lines')->getItems());

        $this->assertCount(1, $items);

        $this->assertSame(
            $firstRequest->code.', '.$secondRequest->code,
            $items[0]->getComponent('request_codes')->getState(),
        );
        $this->assertSame(10.0, (float) $items[0]->getComponent('requested_quantity')->getState());
        $this->assertTrue((bool) $items[0]->getComponent('approved')->getState());
        $this->assertSame(6.0, (float) $items[0]->getComponent('quantity')->getState());
    }

    public function test_bulk_approval_distributes_grouped_quantity_across_requests(): void
    {
        [$origin, $destination] = $this->prepareWarehouses();

        $item = Item::factory()->create();
        InventoryBalance::factory()->create([
            'warehouse_id' => $origin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 3,
        ]);

        $firstRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'created_at' => now()->subDays(2),
        ]);
        $firstLine = ItemRequestLine::factory()->create([
            'item_request_id' => $firstRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $secondRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'created_at' => now()->subDay(),
        ]);
        $secondLine = ItemRequestLine::factory()->create([
            'item_request_id' => $secondRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        Livewire::test(ListItemRequests::class)
            ->callTableBulkAction('approve_selected', [$firstRequest, $secondRequest], data: [
                'lines' => [
                    [
                        'approved' => true,
                        'quantity' => 3,
                        'requested_quantity' => 4,
                        'lines_json' => json_encode([
                            ['request_id' => $firstRequest->getKey(), 'line_id' => $firstLine->getKey(), 'quantity' => 2],
                            ['request_id' => $secondRequest->getKey(), 'line_id' => $secondLine->getKey(), 'quantity' => 2],
                        ]),
                    ],
                ],
            ])
            ->assertNotified('2 permintaan diproses');

        $this->assertSame(ItemRequest::STATUS_COMPLETED, $firstRequest->fresh()->status);
        $this->assertSame(ItemRequest::STATUS_PARTIAL, $secondRequest->fresh()->status);

        $this->assertSame(2.0, (float) $firstLine->fresh()->approved_quantity);
        $this->assertSame(1.0, (float) $secondLine->fresh()->approved_quantity);

        $this->assertSame(0.0, $this->onHand($origin, $item));
        $this->assertSame(3.0, $this->onHand($destination, $item));
    }

    public function test_bulk_approval_can_exceed_the_total_requested_quantity(): void
    {
        [$origin, $destination] = $this->prepareWarehouses();

        $item = Item::factory()->create();
        InventoryBalance::factory()->create([
            'warehouse_id' => $origin->getKey(),
            'item_id' => $item->getKey(),
            'quantity_on_hand' => 10,
        ]);

        $firstRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'created_at' => now()->subDays(2),
        ]);
        $firstLine = ItemRequestLine::factory()->create([
            'item_request_id' => $firstRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $secondRequest = ItemRequest::factory()->create([
            'status' => ItemRequest::STATUS_PENDING,
            'created_at' => now()->subDay(),
        ]);
        $secondLine = ItemRequestLine::factory()->create([
            'item_request_id' => $secondRequest->getKey(),
            'item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        Livewire::test(ListItemRequests::class)
            ->callTableBulkAction('approve_selected', [$firstRequest, $secondRequest], data: [
                'lines' => [
                    [
                        'approved' => true,
                        'quantity' => 6,
                        'requested_quantity' => 4,
                        'lines_json' => json_encode([
                            ['request_id' => $firstRequest->getKey(), 'line_id' => $firstLine->getKey(), 'quantity' => 2],
                            ['request_id' => $secondRequest->getKey(), 'line_id' => $secondLine->getKey(), 'quantity' => 2],
                        ]),
                    ],
                ],
            ])
            ->assertNotified('2 permintaan diproses');

        $this->assertSame(ItemRequest::STATUS_COMPLETED, $firstRequest->fresh()->status);
        $this->assertSame(ItemRequest::STATUS_COMPLETED, $secondRequest->fresh()->status);

        $this->assertSame(2.0, (float) $firstLine->fresh()->approved_quantity);
        $this->assertSame(4.0, (float) $secondLine->fresh()->approved_quantity);

        $this->assertSame(4.0, $this->onHand($origin, $item));
        $this->assertSame(6.0, $this->onHand($destination, $item));
    }

    public function test_bulk_approval_reports_request_that_cannot_be_processed(): void
    {
        [$origin] = $this->prepareWarehouses();

        $availableItem = Item::factory()->create();
        $scarceItem = Item::factory()->create();

        InventoryBalance::factory()->create([
            'warehouse_id' => $origin->getKey(),
            'item_id' => $availableItem->getKey(),
            'quantity_on_hand' => 10,
        ]);

        InventoryBalance::factory()->create([
            'warehouse_id' => $origin->getKey(),
            'item_id' => $scarceItem->getKey(),
            'quantity_on_hand' => 1,
        ]);

        $validRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        $validLine = ItemRequestLine::factory()->create([
            'item_request_id' => $validRequest->getKey(),
            'item_id' => $availableItem->getKey(),
            'quantity' => 2,
        ]);

        $invalidRequest = ItemRequest::factory()->create(['status' => ItemRequest::STATUS_PENDING]);
        $invalidLine = ItemRequestLine::factory()->create([
            'item_request_id' => $invalidRequest->getKey(),
            'item_id' => $scarceItem->getKey(),
            'quantity' => 3,
        ]);

        Livewire::test(ListItemRequests::class)
            ->callTableBulkAction('approve_selected', [$validRequest, $invalidRequest], data: [
                'lines' => [
                    $this->approvalRow($validRequest, $validLine, approved: true, quantity: 2),
                    $this->approvalRow($invalidRequest, $invalidLine, approved: true, quantity: 3),
                ],
            ])
            ->assertNotified('Sebagian permintaan gagal diproses');

        $this->assertSame(ItemRequest::STATUS_COMPLETED, $validRequest->fresh()->status);
        $this->assertSame(ItemRequest::STATUS_PENDING, $invalidRequest->fresh()->status);
        $this->assertSame(ItemRequestLine::APPROVAL_PENDING, $invalidLine->fresh()->approval_status);
        $this->assertSame(8.0, $this->onHand($origin, $availableItem));
        $this->assertSame(1.0, $this->onHand($origin, $scarceItem));
    }

    /**
     * @return array<string, mixed>
     */
    private function approvalRow(
        ItemRequest $request,
        ItemRequestLine $line,
        bool $approved,
        float $quantity,
        ?string $rejectionNote = null,
    ): array {
        return [
            'approved' => $approved,
            'quantity' => $quantity,
            'requested_quantity' => (float) $line->quantity,
            'lines_json' => json_encode([
                [
                    'request_id' => $request->getKey(),
                    'line_id' => $line->getKey(),
                    'quantity' => (float) $line->quantity,
                ],
            ]),
            'rejection_note' => $rejectionNote,
        ];
    }

    /**
     * @return array{0: Warehouse, 1: Warehouse}
     */
    private function prepareWarehouses(): array
    {
        $origin = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        ItemRequestSetting::current()->update([
            'warehouse_id' => $origin->getKey(),
            'destination_warehouse_id' => $destination->getKey(),
        ]);

        return [$origin, $destination];
    }

    private function onHand(Warehouse $warehouse, Item $item): float
    {
        return (float) InventoryBalance::query()
            ->where('warehouse_id', $warehouse->getKey())
            ->where('item_id', $item->getKey())
            ->value('quantity_on_hand');
    }
}
