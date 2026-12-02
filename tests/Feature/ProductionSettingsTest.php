<?php

namespace Tests\Feature;

use App\Filament\Pages\ProductionSettings;
use App\Models\Division;
use App\Models\ProductionSetting;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_settings_page_saves_default_and_division_settings(): void
    {
        $material = Warehouse::factory()->create();
        $output = Warehouse::factory()->create();
        $division = Division::factory()->create();
        $overrideMaterial = Warehouse::factory()->create();
        $overrideOutput = Warehouse::factory()->create();

        Livewire::test(ProductionSettings::class)
            ->fillForm([
                'material_warehouse_id' => $material->getKey(),
                'output_warehouse_id' => $output->getKey(),
                'division_rows' => [
                    [
                        'division_id' => (string) $division->getKey(),
                        'material_warehouse_id' => $overrideMaterial->getKey(),
                        'output_warehouse_id' => $overrideOutput->getKey(),
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan disimpan');

        $default = ProductionSetting::current();

        $this->assertSame($material->getKey(), $default->material_warehouse_id);
        $this->assertSame($output->getKey(), $default->output_warehouse_id);

        $override = ProductionSetting::query()
            ->where('division_id', $division->getKey())
            ->sole();

        $this->assertSame($overrideMaterial->getKey(), $override->material_warehouse_id);
        $this->assertSame($overrideOutput->getKey(), $override->output_warehouse_id);
    }

    public function test_settings_page_allows_identical_material_and_output_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();
        $division = Division::factory()->create();

        Livewire::test(ProductionSettings::class)
            ->fillForm([
                'material_warehouse_id' => $warehouse->getKey(),
                'output_warehouse_id' => $warehouse->getKey(),
                'division_rows' => [
                    [
                        'division_id' => (string) $division->getKey(),
                        'material_warehouse_id' => $warehouse->getKey(),
                        'output_warehouse_id' => $warehouse->getKey(),
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan disimpan');

        $default = ProductionSetting::current();

        $this->assertSame($warehouse->getKey(), $default->material_warehouse_id);
        $this->assertSame($warehouse->getKey(), $default->output_warehouse_id);

        $override = ProductionSetting::query()
            ->where('division_id', $division->getKey())
            ->sole();

        $this->assertSame($warehouse->getKey(), $override->material_warehouse_id);
        $this->assertSame($warehouse->getKey(), $override->output_warehouse_id);
    }

    public function test_settings_page_allows_division_with_only_output_warehouse(): void
    {
        $material = Warehouse::factory()->create();
        $output = Warehouse::factory()->create();
        $division = Division::factory()->create();
        $overrideOutput = Warehouse::factory()->create();

        Livewire::test(ProductionSettings::class)
            ->fillForm([
                'material_warehouse_id' => $material->getKey(),
                'output_warehouse_id' => $output->getKey(),
                'division_rows' => [
                    [
                        'division_id' => (string) $division->getKey(),
                        'material_warehouse_id' => null,
                        'output_warehouse_id' => $overrideOutput->getKey(),
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $override = ProductionSetting::query()
            ->where('division_id', $division->getKey())
            ->sole();

        $this->assertNull($override->material_warehouse_id);
        $this->assertSame($overrideOutput->getKey(), $override->output_warehouse_id);
    }

    public function test_clearing_a_division_row_deletes_the_override(): void
    {
        $material = Warehouse::factory()->create();
        $output = Warehouse::factory()->create();
        $division = Division::factory()->create();

        ProductionSetting::query()->create([
            'division_id' => $division->getKey(),
            'material_warehouse_id' => $material->getKey(),
            'output_warehouse_id' => $output->getKey(),
        ]);

        Livewire::test(ProductionSettings::class)
            ->fillForm([
                'material_warehouse_id' => $material->getKey(),
                'output_warehouse_id' => $output->getKey(),
                'division_rows' => [
                    [
                        'division_id' => (string) $division->getKey(),
                        'material_warehouse_id' => null,
                        'output_warehouse_id' => null,
                        'production_batch_id' => null,
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseMissing('production_settings', [
            'division_id' => $division->getKey(),
        ]);
    }

    public function test_resolve_for_prefers_division_row_and_falls_back_to_default(): void
    {
        $material = Warehouse::factory()->create();
        $output = Warehouse::factory()->create();

        $default = ProductionSetting::current();
        $default->update([
            'material_warehouse_id' => $material->getKey(),
            'output_warehouse_id' => $output->getKey(),
        ]);

        $division = Division::factory()->create();

        $this->assertSame($default->getKey(), ProductionSetting::resolveFor($division->getKey())?->getKey());
        $this->assertSame($default->getKey(), ProductionSetting::resolveFor(null)?->getKey());

        $overrideOutput = Warehouse::factory()->create();

        $override = ProductionSetting::query()->create([
            'division_id' => $division->getKey(),
            'output_warehouse_id' => $overrideOutput->getKey(),
        ]);

        $resolved = ProductionSetting::resolveFor($division->getKey());

        $this->assertSame($override->getKey(), $resolved?->getKey());
        $this->assertNull($resolved?->material_warehouse_id);
        $this->assertSame($overrideOutput->getKey(), $resolved?->output_warehouse_id);
    }
}
