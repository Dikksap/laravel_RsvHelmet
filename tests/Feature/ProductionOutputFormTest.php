<?php

namespace Tests\Feature;

use App\Livewire\ProductionOutputForm;
use App\Models\Division;
use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemComponent;
use App\Models\ProductionBatch;
use App\Models\ProductionSetting;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionOutputFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_form_renders_for_guests(): void
    {
        Division::factory()->create(['name' => 'Divisi A']);

        $this->get('/hasil-produksi')
            ->assertOk()
            ->assertSee('Formulir Hasil Produksi')
            ->assertSee('Nama pencatat')
            ->assertSee('Divisi produksi')
            ->assertSee('Pilih divisi')
            ->assertSee('Pilih divisi terlebih dahulu');
    }

    public function test_records_multiple_items_using_division_production_settings(): void
    {
        [$division, $productA, $material, $materialWarehouse, $outputWarehouse, $batch] = $this->fixture('Divisi A');
        $productB = $this->productFor($division, $material);

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Budi Santoso')
            ->set('division_id', $division->getKey())
            ->set('note', 'Shift pagi')
            ->set('lines', [
                ['key' => 1, 'item_id' => $productA->getKey(), 'item_query' => '', 'quantity' => '4', 'consume_materials' => true],
                ['key' => 2, 'item_id' => $productB->getKey(), 'item_query' => '', 'quantity' => '2', 'consume_materials' => true],
            ])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true)
            ->assertSee('Hasil produksi tercatat')
            ->assertSee('Divisi A')
            ->assertSee('Budi Santoso');

        $outputs = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->get();

        $this->assertCount(2, $outputs);

        $outputA = $outputs->firstWhere('item_id', $productA->getKey());

        $this->assertSame($outputWarehouse->getKey(), $outputA->warehouse_id);
        $this->assertSame($division->getKey(), $outputA->division_id);
        $this->assertSame($batch->getKey(), $outputA->production_batch_id);
        $this->assertSame("PRODUKSI-{$batch->batch_code}", $outputA->reference);
        $this->assertStringContainsString('Budi Santoso', (string) $outputA->note);
        $this->assertStringContainsString('form publik', (string) $outputA->note);
        $this->assertStringContainsString('Shift pagi', (string) $outputA->note);

        $this->assertEqualsWithDelta(988.0, $this->onHand($material, $materialWarehouse), 0.001);
        $this->assertEqualsWithDelta(4.0, $this->onHand($productA, $outputWarehouse), 0.001);
        $this->assertEqualsWithDelta(2.0, $this->onHand($productB, $outputWarehouse), 0.001);

        $this->assertSame(2, InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_OUT_PRODUCTION)
            ->count());
    }

    public function test_material_cut_can_be_skipped_per_line(): void
    {
        [$division, $productA, $material, $materialWarehouse, $outputWarehouse] = $this->fixture('Divisi A');
        $productB = $this->productFor($division, $material);

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Sari')
            ->set('division_id', $division->getKey())
            ->set('lines', [
                ['key' => 1, 'item_id' => $productA->getKey(), 'item_query' => '', 'quantity' => '3', 'consume_materials' => true],
                ['key' => 2, 'item_id' => $productB->getKey(), 'item_query' => '', 'quantity' => '5', 'consume_materials' => false],
            ])
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(2, InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->count());

        $consumption = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_OUT_PRODUCTION)
            ->sole();

        $this->assertSame($material->getKey(), $consumption->item_id);
        $this->assertEqualsWithDelta(994.0, $this->onHand($material, $materialWarehouse), 0.001);
        $this->assertEqualsWithDelta(3.0, $this->onHand($productA, $outputWarehouse), 0.001);
        $this->assertEqualsWithDelta(5.0, $this->onHand($productB, $outputWarehouse), 0.001);
    }

    public function test_duplicate_items_are_rejected(): void
    {
        [$division, $product] = $this->fixture();

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Budi')
            ->set('division_id', $division->getKey())
            ->set('lines', [
                ['key' => 1, 'item_id' => $product->getKey(), 'item_query' => '', 'quantity' => '1', 'consume_materials' => true],
                ['key' => 2, 'item_id' => $product->getKey(), 'item_query' => '', 'quantity' => '2', 'consume_materials' => true],
            ])
            ->call('submit')
            ->assertHasErrors(['lines.1.item_id']);

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_item_without_active_composition_is_rejected(): void
    {
        [$division] = $this->fixture();

        $plainItem = Item::factory()->withDivision($division)->create();

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Budi')
            ->set('division_id', $division->getKey())
            ->set('lines', [
                ['key' => 1, 'item_id' => $plainItem->getKey(), 'item_query' => '', 'quantity' => '1', 'consume_materials' => true],
            ])
            ->call('submit')
            ->assertHasErrors(['lines.0.item_id']);

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_missing_production_setting_is_rejected_per_line(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi Tanpa Pengaturan']);
        $product = Item::factory()->withDivision($division)->create();
        $material = Item::factory()->create();

        ItemComponent::factory()->create([
            'parent_item_id' => $product->getKey(),
            'component_item_id' => $material->getKey(),
            'quantity' => 1,
            'is_active' => true,
        ]);

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Budi')
            ->set('division_id', $division->getKey())
            ->set('lines', [
                ['key' => 1, 'item_id' => $product->getKey(), 'item_query' => '', 'quantity' => '1', 'consume_materials' => true],
            ])
            ->call('submit')
            ->assertHasErrors(['lines.0.item_id'])
            ->assertSee('belum lengkap');

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_material_warehouse_is_not_required_when_cut_is_disabled(): void
    {
        [$division, $product, , , $outputWarehouse, $batch] = $this->fixture();

        ProductionSetting::query()
            ->where('division_id', $division->getKey())
            ->update(['material_warehouse_id' => null]);

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Budi')
            ->set('division_id', $division->getKey())
            ->set('lines', [
                ['key' => 1, 'item_id' => $product->getKey(), 'item_query' => '', 'quantity' => '2', 'consume_materials' => false],
            ])
            ->call('submit')
            ->assertHasNoErrors();

        $output = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->sole();

        $this->assertSame($outputWarehouse->getKey(), $output->warehouse_id);
        $this->assertSame($batch->getKey(), $output->production_batch_id);
        $this->assertSame(0, InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_OUT_PRODUCTION)
            ->count());
    }

    public function test_insufficient_material_rolls_back_all_lines(): void
    {
        [$division, $productA, $materialA, $materialWarehouse] = $this->fixture('Divisi A');

        $materialB = Item::factory()->create();
        $productB = $this->productFor($division, $materialB);

        InventoryBalance::factory()->create([
            'warehouse_id' => $materialWarehouse->getKey(),
            'item_id' => $materialB->getKey(),
            'quantity_on_hand' => 0,
        ]);

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Budi')
            ->set('division_id', $division->getKey())
            ->set('lines', [
                ['key' => 1, 'item_id' => $productA->getKey(), 'item_query' => '', 'quantity' => '2', 'consume_materials' => true],
                ['key' => 2, 'item_id' => $productB->getKey(), 'item_query' => '', 'quantity' => '1', 'consume_materials' => true],
            ])
            ->call('submit')
            ->assertHasErrors(['lines.1.quantity']);

        $this->assertSame(0, InventoryMovement::query()->count());
        $this->assertEqualsWithDelta(1000.0, $this->onHand($materialA, $materialWarehouse), 0.001);
    }

    public function test_division_must_be_selected_before_recording(): void
    {
        [, $product] = $this->fixture();

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Budi')
            ->set('lines', [
                ['key' => 1, 'item_id' => $product->getKey(), 'item_query' => '', 'quantity' => '1', 'consume_materials' => true],
            ])
            ->call('submit')
            ->assertHasErrors(['division_id'])
            ->assertSee('Divisi wajib dipilih.');

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_item_of_another_division_uses_the_selected_division_settings(): void
    {
        [$division, , $material, $materialWarehouse, $outputWarehouse, $batch] = $this->fixture('Divisi Pre Assembly');
        $otherDivision = Division::factory()->create(['name' => 'Divisi Assembly']);

        $semiMaterial = Item::factory()->withDivision($otherDivision)->create();

        ItemComponent::factory()->create([
            'parent_item_id' => $semiMaterial->getKey(),
            'component_item_id' => $material->getKey(),
            'quantity' => 2,
            'is_active' => true,
        ]);

        Livewire::test(ProductionOutputForm::class)
            ->set('recorder_name', 'Budi')
            ->set('division_id', $division->getKey())
            ->set('lines', [
                ['key' => 1, 'item_id' => $semiMaterial->getKey(), 'item_query' => '', 'quantity' => '3', 'consume_materials' => true],
            ])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true);

        $output = InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->sole();

        $this->assertSame($semiMaterial->getKey(), $output->item_id);
        $this->assertSame($otherDivision->getKey(), (int) $semiMaterial->division_id);
        $this->assertSame($division->getKey(), $output->division_id);
        $this->assertSame($outputWarehouse->getKey(), $output->warehouse_id);
        $this->assertSame($batch->getKey(), $output->production_batch_id);
        $this->assertSame("PRODUKSI-{$batch->batch_code}", $output->reference);

        $this->assertEqualsWithDelta(994.0, $this->onHand($material, $materialWarehouse), 0.001);
        $this->assertEqualsWithDelta(3.0, $this->onHand($semiMaterial, $outputWarehouse), 0.001);
    }

    public function test_changing_division_keeps_lines_and_uses_the_new_settings(): void
    {
        [$divisionA, $product] = $this->fixture('Divisi A');
        [$divisionB, , , , $outputWarehouseB, $batchB] = $this->fixture('Divisi B');

        $component = Livewire::test(ProductionOutputForm::class)
            ->set('division_id', $divisionA->getKey())
            ->set('lines', [
                ['key' => 1, 'item_id' => $product->getKey(), 'item_query' => '', 'quantity' => '4', 'consume_materials' => true],
            ])
            ->set('division_id', $divisionB->getKey())
            ->assertSet('lines.0.item_id', $product->getKey())
            ->assertSet('lines.0.quantity', '4');

        $preview = $component->viewData('previews')[0];

        $this->assertSame('Divisi B', $preview['division']);
        $this->assertSame($outputWarehouseB->name, $preview['output_warehouse']);
        $this->assertSame($batchB->batch_code, $preview['batch']);
    }

    public function test_item_search_is_not_scoped_to_the_selected_division(): void
    {
        [$divisionA, $productA] = $this->fixture('Divisi A');
        [, $productB] = $this->fixture('Divisi B');

        $component = Livewire::test(ProductionOutputForm::class)
            ->set('division_id', $divisionA->getKey())
            ->set('lines.0.item_query', (string) $productB->item_name);

        $this->assertTrue(collect($component->viewData('searchResults')[0])->contains('id', $productB->getKey()));

        $component->set('lines.0.item_query', (string) $productA->item_name);

        $this->assertTrue(collect($component->viewData('searchResults')[0])->contains('id', $productA->getKey()));
    }

    public function test_recorder_name_and_honeypot_are_validated(): void
    {
        [$division, $product] = $this->fixture();

        Livewire::test(ProductionOutputForm::class)
            ->set('division_id', $division->getKey())
            ->set('website', 'https://spam.example')
            ->set('lines', [
                ['key' => 1, 'item_id' => $product->getKey(), 'item_query' => '', 'quantity' => '1', 'consume_materials' => true],
            ])
            ->call('submit')
            ->assertHasErrors(['recorder_name', 'website']);

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    /**
     * @return array{0: Division, 1: Item, 2: Item, 3: Warehouse, 4: Warehouse, 5: ProductionBatch}
     */
    private function fixture(string $divisionName = 'Produksi'): array
    {
        $division = Division::factory()->create(['name' => $divisionName]);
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

    private function productFor(Division $division, Item $material): Item
    {
        $product = Item::factory()->withDivision($division)->create();

        ItemComponent::factory()->create([
            'parent_item_id' => $product->getKey(),
            'component_item_id' => $material->getKey(),
            'quantity' => 2,
            'is_active' => true,
        ]);

        return $product;
    }

    private function onHand(Item $item, Warehouse $warehouse): float
    {
        return (float) InventoryBalance::query()
            ->where('item_id', $item->getKey())
            ->where('warehouse_id', $warehouse->getKey())
            ->value('quantity_on_hand');
    }
}
