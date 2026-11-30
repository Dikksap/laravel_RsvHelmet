<?php

namespace Tests\Feature;

use App\Filament\Resources\InventoryMovements\Pages\EditInventoryMovement;
use App\Filament\Resources\InventoryMovements\Pages\ListInventoryMovements;
use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\ProductionBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryMovementBatchEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_edit_page_renders_for_a_stock_transaction(): void
    {
        $movement = InventoryMovement::factory()->create();

        $this->get("/admin/inventory-movements/{$movement->getKey()}/edit")->assertOk();
    }

    public function test_batch_can_be_added_to_a_transaction_without_changing_quantity_or_stock(): void
    {
        $balance = InventoryBalance::factory()->create(['quantity_on_hand' => 30]);
        $batch = ProductionBatch::factory()->create();

        $movement = InventoryMovement::factory()->create([
            'type' => InventoryMovement::TYPE_IN_PURCHASE,
            'item_id' => $balance->item_id,
            'warehouse_id' => $balance->warehouse_id,
            'quantity' => 5,
            'production_batch_id' => null,
        ]);

        Livewire::test(EditInventoryMovement::class, ['record' => $movement->getRouteKey()])
            ->assertFormSet(['production_batch_id' => null])
            ->fillForm(['production_batch_id' => $batch->getKey()])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Batch transaksi diperbarui');

        $movement->refresh();

        $this->assertSame($batch->getKey(), $movement->production_batch_id);
        $this->assertSame(5.0, (float) $movement->quantity);
        $this->assertSame(30.0, (float) $balance->fresh()->quantity_on_hand);
    }

    public function test_batch_can_be_removed_from_a_transaction(): void
    {
        $batch = ProductionBatch::factory()->create();

        $movement = InventoryMovement::factory()->create([
            'production_batch_id' => $batch->getKey(),
        ]);

        Livewire::test(EditInventoryMovement::class, ['record' => $movement->getRouteKey()])
            ->fillForm(['production_batch_id' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($movement->fresh()->production_batch_id);
    }

    public function test_cancelled_batch_cannot_be_assigned_to_a_transaction(): void
    {
        $batch = ProductionBatch::factory()->create([
            'status' => ProductionBatch::STATUS_CANCELLED,
        ]);

        $movement = InventoryMovement::factory()->create(['production_batch_id' => null]);

        Livewire::test(EditInventoryMovement::class, ['record' => $movement->getRouteKey()])
            ->fillForm(['production_batch_id' => $batch->getKey()])
            ->call('save')
            ->assertHasFormErrors(['production_batch_id']);

        $this->assertNull($movement->fresh()->production_batch_id);
    }

    public function test_transaction_keeps_its_cancelled_batch_when_saved_unchanged(): void
    {
        $batch = ProductionBatch::factory()->create([
            'status' => ProductionBatch::STATUS_CANCELLED,
        ]);

        $movement = InventoryMovement::factory()->create([
            'production_batch_id' => $batch->getKey(),
        ]);

        Livewire::test(EditInventoryMovement::class, ['record' => $movement->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($batch->getKey(), $movement->fresh()->production_batch_id);
    }

    public function test_batch_can_be_added_to_selected_transactions_in_bulk(): void
    {
        $batch = ProductionBatch::factory()->create();
        $first = InventoryMovement::factory()->create(['production_batch_id' => null]);
        $second = InventoryMovement::factory()->create(['production_batch_id' => null]);
        $untouched = InventoryMovement::factory()->create(['production_batch_id' => null]);

        Livewire::test(ListInventoryMovements::class)
            ->callTableBulkAction('bulkEditBatch', [$first, $second], [
                'remove_batch' => false,
                'production_batch_id' => $batch->getKey(),
            ])
            ->assertHasNoTableBulkActionErrors()
            ->assertNotified('Batch diperbarui');

        $this->assertSame($batch->getKey(), $first->fresh()->production_batch_id);
        $this->assertSame($batch->getKey(), $second->fresh()->production_batch_id);
        $this->assertNull($untouched->fresh()->production_batch_id);
    }

    public function test_batch_can_be_removed_from_selected_transactions_in_bulk(): void
    {
        $batch = ProductionBatch::factory()->create();

        $first = InventoryMovement::factory()->create(['production_batch_id' => $batch->getKey()]);
        $second = InventoryMovement::factory()->create(['production_batch_id' => $batch->getKey()]);

        Livewire::test(ListInventoryMovements::class)
            ->callTableBulkAction('bulkEditBatch', [$first, $second], [
                'remove_batch' => true,
            ])
            ->assertHasNoTableBulkActionErrors()
            ->assertNotified('Batch dihapus');

        $this->assertNull($first->fresh()->production_batch_id);
        $this->assertNull($second->fresh()->production_batch_id);
    }

    public function test_cancelled_batch_cannot_be_assigned_in_bulk(): void
    {
        $batch = ProductionBatch::factory()->create([
            'status' => ProductionBatch::STATUS_CANCELLED,
        ]);

        $movement = InventoryMovement::factory()->create(['production_batch_id' => null]);

        Livewire::test(ListInventoryMovements::class)
            ->callTableBulkAction('bulkEditBatch', [$movement], [
                'remove_batch' => false,
                'production_batch_id' => $batch->getKey(),
            ])
            ->assertHasTableBulkActionErrors(['production_batch_id' => 'in']);

        $this->assertNull($movement->fresh()->production_batch_id);
    }

    public function test_bulk_edit_requires_a_batch_when_not_removing(): void
    {
        $movement = InventoryMovement::factory()->create(['production_batch_id' => null]);

        Livewire::test(ListInventoryMovements::class)
            ->callTableBulkAction('bulkEditBatch', [$movement], [
                'remove_batch' => false,
                'production_batch_id' => null,
            ])
            ->assertHasTableBulkActionErrors(['production_batch_id' => 'required']);

        $this->assertNull($movement->fresh()->production_batch_id);
    }
}
