<?php

namespace Tests\Feature;

use App\Filament\Pages\ProductionOutput;
use App\Models\Division;
use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemComponent;
use App\Models\ProductionBatch;
use App\Models\ProductionSetting;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ProductionOutputService;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Number;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionOutputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_records_output_using_division_production_setting(): void
    {
        [$division, $product, $material, $materialWarehouse, $outputWarehouse, $batch] = $this->fixture();

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 4)
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $output = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->sole();

        $this->assertSame($batch->getKey(), $output->production_batch_id);
        $this->assertSame($outputWarehouse->getKey(), $output->warehouse_id);
        $this->assertSame($division->getKey(), $output->division_id);
        $this->assertSame($product->getKey(), $output->item_id);
        $this->assertEqualsWithDelta(4.0, (float) $output->quantity, 0.001);
        $this->assertStringStartsWith('PRODUKSI-', (string) $output->reference);

        $consumption = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_OUT_PRODUCTION)
            ->sole();

        $this->assertSame($output->getKey(), $consumption->parent_movement_id);
        $this->assertSame($materialWarehouse->getKey(), $consumption->warehouse_id);
        $this->assertSame($batch->getKey(), $consumption->production_batch_id);
        $this->assertEqualsWithDelta(8.0, (float) $consumption->quantity, 0.001);

        $this->assertEqualsWithDelta(992.0, $this->onHand($material, $materialWarehouse), 0.001);
        $this->assertEqualsWithDelta(4.0, $this->onHand($product, $outputWarehouse), 0.001);
    }

    public function test_semi_material_can_be_recorded_as_output(): void
    {
        [$division, , $material, $materialWarehouse, $outputWarehouse, $batch] = $this->fixture();

        $semiMaterial = Item::factory()->withDivision($division)->create();

        ItemComponent::factory()->create([
            'parent_item_id' => $semiMaterial->getKey(),
            'component_item_id' => $material->getKey(),
            'quantity' => 1,
            'is_active' => true,
        ]);

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $semiMaterial->getKey())
            ->set('data.quantity', 2)
            ->call('save')
            ->assertHasNoFormErrors();

        $output = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->where('item_id', $semiMaterial->getKey())
            ->sole();

        $this->assertSame($batch->getKey(), $output->production_batch_id);
        $this->assertSame($outputWarehouse->getKey(), $output->warehouse_id);
        $this->assertEqualsWithDelta(998.0, $this->onHand($material, $materialWarehouse), 0.001);
    }

    public function test_records_output_without_consuming_materials_when_toggle_is_off(): void
    {
        [$division, $product, $material, $materialWarehouse, $outputWarehouse, $batch] = $this->fixture();

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 4)
            ->set('data.consume_materials', false)
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $output = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->sole();

        $this->assertSame($outputWarehouse->getKey(), $output->warehouse_id);
        $this->assertSame($batch->getKey(), $output->production_batch_id);
        $this->assertEqualsWithDelta(4.0, (float) $output->quantity, 0.001);

        $this->assertSame(0, InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_OUT_PRODUCTION)
            ->count());
        $this->assertEqualsWithDelta(1000.0, $this->onHand($material, $materialWarehouse), 0.001);
        $this->assertEqualsWithDelta(4.0, $this->onHand($product, $outputWarehouse), 0.001);
    }

    public function test_success_notification_names_the_resolved_output_warehouse(): void
    {
        [$division, $product, , , $outputWarehouse] = $this->fixture();

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 4)
            ->set('data.consume_materials', false)
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified(
                Notification::make()
                    ->success()
                    ->title('Hasil produksi tercatat')
                    ->body($product->item_code.' sebanyak '
                        .Number::format(4.0, maxPrecision: 3, locale: app()->getLocale())
                        .' masuk ke '.$outputWarehouse->name.'.'),
            );
    }

    public function test_material_warehouse_is_not_required_when_material_is_not_consumed(): void
    {
        [$division, $product, , , $outputWarehouse, $batch] = $this->fixture();

        ProductionSetting::query()
            ->where('division_id', $division->getKey())
            ->update(['material_warehouse_id' => null]);

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 2)
            ->set('data.consume_materials', false)
            ->call('save')
            ->assertHasNoFormErrors();

        $output = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->sole();

        $this->assertSame($outputWarehouse->getKey(), $output->warehouse_id);
        $this->assertSame($batch->getKey(), $output->production_batch_id);
    }

    public function test_default_setting_is_used_when_division_has_no_override(): void
    {
        $product = Item::factory()->create();
        $material = Item::factory()->create();

        ItemComponent::factory()->create([
            'parent_item_id' => $product->getKey(),
            'component_item_id' => $material->getKey(),
            'quantity' => 2,
            'is_active' => true,
        ]);

        $materialWarehouse = Warehouse::factory()->create();
        $outputWarehouse = Warehouse::factory()->create();

        InventoryBalance::factory()->create([
            'warehouse_id' => $materialWarehouse->getKey(),
            'item_id' => $material->getKey(),
            'quantity_on_hand' => 1000,
        ]);

        $batch = ProductionBatch::factory()->create(['status' => ProductionBatch::STATUS_RUNNING]);

        ProductionSetting::current()->update([
            'material_warehouse_id' => $materialWarehouse->getKey(),
            'output_warehouse_id' => $outputWarehouse->getKey(),
            'production_batch_id' => $batch->getKey(),
        ]);

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', Division::factory()->create()->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 3)
            ->call('save')
            ->assertHasNoFormErrors();

        $output = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->sole();

        $this->assertSame($outputWarehouse->getKey(), $output->warehouse_id);
        $this->assertSame($batch->getKey(), $output->production_batch_id);
    }

    public function test_missing_division_columns_are_completed_from_default_setting(): void
    {
        [$division, $product, $material, $materialWarehouse, , $batch] = $this->fixture();

        $overrideOutput = Warehouse::factory()->create();

        ProductionSetting::current()->update([
            'material_warehouse_id' => $materialWarehouse->getKey(),
            'output_warehouse_id' => Warehouse::factory()->create()->getKey(),
            'production_batch_id' => $batch->getKey(),
        ]);

        ProductionSetting::query()
            ->where('division_id', $division->getKey())
            ->update([
                'material_warehouse_id' => null,
                'output_warehouse_id' => $overrideOutput->getKey(),
                'production_batch_id' => null,
            ]);

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 2)
            ->call('save')
            ->assertHasNoFormErrors();

        $output = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->sole();

        $this->assertSame($overrideOutput->getKey(), $output->warehouse_id);

        $consumption = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_OUT_PRODUCTION)
            ->sole();

        $this->assertSame($materialWarehouse->getKey(), $consumption->warehouse_id);
        $this->assertEqualsWithDelta(996.0, $this->onHand($material, $materialWarehouse), 0.001);
    }

    public function test_rejects_item_without_active_composition(): void
    {
        [$division] = $this->fixture();

        $itemWithoutComposition = Item::factory()->create();

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $itemWithoutComposition->getKey())
            ->set('data.quantity', 1)
            ->call('save')
            ->assertHasFormErrors(['item_id']);

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_rejects_when_production_setting_is_incomplete(): void
    {
        $division = Division::factory()->create();
        $product = Item::factory()->withDivision($division)->create();
        $material = Item::factory()->create();

        ItemComponent::factory()->create([
            'parent_item_id' => $product->getKey(),
            'component_item_id' => $material->getKey(),
            'quantity' => 1,
            'is_active' => true,
        ]);

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 1)
            ->call('save')
            ->assertHasFormErrors(['division_id']);

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_rejects_cancelled_batch_from_setting(): void
    {
        [$division, $product, , , , $batch] = $this->fixture();

        $batch->update(['status' => ProductionBatch::STATUS_CANCELLED]);

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 1)
            ->call('save')
            ->assertHasFormErrors(['division_id']);

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_insufficient_material_rolls_back_the_submission(): void
    {
        [$division, $product, $material, $materialWarehouse] = $this->fixture();

        InventoryBalance::query()
            ->where('item_id', $material->getKey())
            ->where('warehouse_id', $materialWarehouse->getKey())
            ->update(['quantity_on_hand' => 0]);

        Livewire::test(ProductionOutput::class)
            ->set('data.division_id', $division->getKey())
            ->set('data.item_id', $product->getKey())
            ->set('data.quantity', 2)
            ->call('save')
            ->assertHasFormErrors(['quantity']);

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_item_options_only_include_items_with_composition(): void
    {
        $withComposition = Item::factory()->create();
        $material = Item::factory()->create();
        $withoutComposition = Item::factory()->create();

        ItemComponent::factory()->create([
            'parent_item_id' => $withComposition->getKey(),
            'component_item_id' => $material->getKey(),
            'quantity' => 1,
            'is_active' => true,
        ]);

        $query = app(ProductionOutputService::class)->itemsWithCompositionQuery();

        $this->assertTrue((clone $query)->whereKey($withComposition->getKey())->exists());
        $this->assertFalse((clone $query)->whereKey($material->getKey())->exists());
        $this->assertFalse((clone $query)->whereKey($withoutComposition->getKey())->exists());
    }

    /**
     * @return array{0: Division, 1: Item, 2: Item, 3: Warehouse, 4: Warehouse, 5: ProductionBatch}
     */
    private function fixture(): array
    {
        $division = Division::factory()->create();
        $product = Item::factory()->withDivision($division)->create();
        $material = Item::factory()->create();

        ItemComponent::factory()->create([
            'parent_item_id' => $product->getKey(),
            'component_item_id' => $material->getKey(),
            'quantity' => 2,
            'is_active' => true,
        ]);

        $materialWarehouse = Warehouse::factory()->create();
        $outputWarehouse = Warehouse::factory()->create();

        InventoryBalance::factory()->create([
            'warehouse_id' => $materialWarehouse->getKey(),
            'item_id' => $material->getKey(),
            'quantity_on_hand' => 1000,
        ]);

        $batch = ProductionBatch::factory()->create(['status' => ProductionBatch::STATUS_RUNNING]);

        ProductionSetting::query()->create([
            'division_id' => $division->getKey(),
            'material_warehouse_id' => $materialWarehouse->getKey(),
            'output_warehouse_id' => $outputWarehouse->getKey(),
            'production_batch_id' => $batch->getKey(),
        ]);

        return [$division, $product, $material, $materialWarehouse, $outputWarehouse, $batch];
    }

    private function onHand(Item $item, Warehouse $warehouse): float
    {
        return (float) InventoryBalance::query()
            ->where('item_id', $item->getKey())
            ->where('warehouse_id', $warehouse->getKey())
            ->value('quantity_on_hand');
    }
}
