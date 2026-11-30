<?php

namespace Tests\Feature;

use App\Filament\Resources\ItemRequests\Pages\ListItemRequests;
use App\Models\ItemRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ItemRequestListFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_date_range_filter_scopes_item_request_list(): void
    {
        $january = ItemRequest::factory()->create(['created_at' => '2026-01-10 09:00:00']);
        $february = ItemRequest::factory()->create(['created_at' => '2026-02-10 09:00:00']);

        Livewire::test(ListItemRequests::class)
            ->filterTable('request_date', ['from' => '2026-01-01', 'until' => '2026-01-31'])
            ->assertCanSeeTableRecords([$january])
            ->assertCanNotSeeTableRecords([$february]);
    }

    public function test_date_range_filter_accepts_open_ended_range(): void
    {
        $january = ItemRequest::factory()->create(['created_at' => '2026-01-10 09:00:00']);
        $february = ItemRequest::factory()->create(['created_at' => '2026-02-10 09:00:00']);

        Livewire::test(ListItemRequests::class)
            ->filterTable('request_date', ['from' => '2026-02-01'])
            ->assertCanSeeTableRecords([$february])
            ->assertCanNotSeeTableRecords([$january]);
    }

    public function test_period_preset_filter_uses_relative_dates(): void
    {
        $recent = ItemRequest::factory()->create(['created_at' => now()->subDays(2)]);
        $old = ItemRequest::factory()->create(['created_at' => now()->subDays(40)]);

        Livewire::test(ListItemRequests::class)
            ->filterTable('request_period', 'last_7_days')
            ->assertCanSeeTableRecords([$recent])
            ->assertCanNotSeeTableRecords([$old]);
    }

    public function test_list_page_exposes_date_filters_and_bulk_action(): void
    {
        Livewire::test(ListItemRequests::class)
            ->assertTableFilterExists('request_date')
            ->assertTableFilterExists('request_period')
            ->assertTableBulkActionExists('approve_selected');
    }
}
