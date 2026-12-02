<?php

namespace Tests\Feature;

use App\Filament\Pages\ProductionOutputSummary;
use App\Models\Division;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionOutputSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_lists_only_production_output_movements_with_their_division(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $item = Item::factory()->withDivision($division)->create();

        $output = $this->movement(InventoryMovement::TYPE_IN_PRODUCTION, $item, 5);
        $consumption = $this->movement(InventoryMovement::TYPE_OUT_PRODUCTION, $item, 10);
        $purchase = $this->movement(InventoryMovement::TYPE_IN_PURCHASE, $item, 7);

        Livewire::test(ProductionOutputSummary::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$output])
            ->assertCanNotSeeTableRecords([$consumption, $purchase])
            ->assertTableColumnStateSet('item.division.name', 'Divisi A', $output)
            ->assertTableColumnStateSet('quantity', '5.000', $output);
    }

    public function test_division_filter_only_shows_output_of_the_selected_division(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $matching = $this->movement(
            InventoryMovement::TYPE_IN_PRODUCTION,
            Item::factory()->withDivision($division)->create(),
            5,
        );
        $nonMatching = $this->movement(
            InventoryMovement::TYPE_IN_PRODUCTION,
            Item::factory()->withDivision($otherDivision)->create(),
            3,
        );
        $withoutDivision = $this->movement(
            InventoryMovement::TYPE_IN_PRODUCTION,
            Item::factory()->create(),
            1,
        );

        Livewire::test(ProductionOutputSummary::class)
            ->assertTableFilterExists('division_id')
            ->filterTable('division_id', $division->getKey())
            ->assertCanSeeTableRecords([$matching])
            ->assertCanNotSeeTableRecords([$nonMatching, $withoutDivision])
            ->filterTable('division_id', null)
            ->assertCanSeeTableRecords([$matching, $nonMatching, $withoutDivision]);
    }

    public function test_date_range_filter_scopes_the_output_list(): void
    {
        $item = Item::factory()->create();

        $inside = $this->movement(InventoryMovement::TYPE_IN_PRODUCTION, $item, 4, '2026-01-15 08:00:00');
        $outside = $this->movement(InventoryMovement::TYPE_IN_PRODUCTION, $item, 6, '2026-02-15 08:00:00');

        Livewire::test(ProductionOutputSummary::class)
            ->filterTable('occurred_at', ['from' => '2026-01-01', 'until' => '2026-01-31'])
            ->assertCanSeeTableRecords([$inside])
            ->assertCanNotSeeTableRecords([$outside]);
    }

    public function test_summarises_output_quantity_per_division(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $item = Item::factory()->withDivision($division)->create();
        $otherItem = Item::factory()->withDivision($otherDivision)->create();

        $this->movement(InventoryMovement::TYPE_IN_PRODUCTION, $item, 4);
        $this->movement(InventoryMovement::TYPE_IN_PRODUCTION, $item, 6);
        $this->movement(InventoryMovement::TYPE_IN_PRODUCTION, $otherItem, 3);
        $this->movement(InventoryMovement::TYPE_IN_PRODUCTION, Item::factory()->create(), 2);
        $this->movement(InventoryMovement::TYPE_OUT_PRODUCTION, $item, 100);

        $summaries = collect(Livewire::test(ProductionOutputSummary::class)
            ->assertOk()
            ->instance()
            ->getDivisionSummaries())
            ->keyBy('division');

        $this->assertEqualsWithDelta(10.0, $summaries['Divisi A']['quantity'], 0.001);
        $this->assertSame(2, $summaries['Divisi A']['movements']);
        $this->assertEqualsWithDelta(3.0, $summaries['Divisi B']['quantity'], 0.001);
        $this->assertSame(1, $summaries['Divisi B']['movements']);
        $this->assertEqualsWithDelta(2.0, $summaries['—']['quantity'], 0.001);
    }

    public function test_summaries_follow_the_active_division_filter(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $this->movement(
            InventoryMovement::TYPE_IN_PRODUCTION,
            Item::factory()->withDivision($division)->create(),
            4,
        );
        $this->movement(
            InventoryMovement::TYPE_IN_PRODUCTION,
            Item::factory()->withDivision($otherDivision)->create(),
            9,
        );

        $summaries = collect(Livewire::test(ProductionOutputSummary::class)
            ->filterTable('division_id', $division->getKey())
            ->instance()
            ->getDivisionSummaries())
            ->keyBy('division');

        $this->assertSame(['Divisi A'], $summaries->keys()->all());
        $this->assertEqualsWithDelta(4.0, $summaries['Divisi A']['quantity'], 0.001);
    }

    private function movement(
        string $type,
        Item $item,
        float $quantity,
        ?string $occurredAt = null,
    ): InventoryMovement {
        return InventoryMovement::factory()->create([
            'type' => $type,
            'item_id' => $item->getKey(),
            'warehouse_id' => Warehouse::factory()->create()->getKey(),
            'quantity' => $quantity,
            'occurred_at' => filled($occurredAt) ? $occurredAt : now(),
        ]);
    }
}
