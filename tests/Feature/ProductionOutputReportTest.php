<?php

namespace Tests\Feature;

use App\Filament\Pages\ProductionOutputSummary;
use App\Models\Division;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ProductionBatch;
use App\Models\Uom;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ProductionOutputReportExcelService;
use App\Services\ProductionOutputReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ProductionOutputReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_authenticated_user_can_download_the_production_output_report(): void
    {
        $this->movement(Item::factory()->create(), 4);

        $response = $this->get(route('filament.admin.production-output.report'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_guest_is_redirected_to_the_panel_login(): void
    {
        Auth::logout();

        $this->get(route('filament.admin.production-output.report'))
            ->assertRedirectContains('/admin/login');
    }

    public function test_report_only_contains_production_output_movements_of_the_selected_division(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $matching = $this->movement(Item::factory()->withDivision($otherDivision)->create(), 5, [
            'division_id' => $division->getKey(),
        ]);
        $otherDivisionMovement = $this->movement(Item::factory()->withDivision($division)->create(), 3, [
            'division_id' => $otherDivision->getKey(),
        ]);
        $this->movement(Item::factory()->create(), 2);

        InventoryMovement::factory()->create([
            'type' => InventoryMovement::TYPE_OUT_PRODUCTION,
            'item_id' => Item::factory()->create(['division_id' => $division->getKey()])->getKey(),
            'warehouse_id' => Warehouse::factory()->create()->getKey(),
            'quantity' => 9,
            'occurred_at' => now(),
        ]);

        $report = app(ProductionOutputReportService::class)->build([
            'division_id' => $division->getKey(),
        ]);

        $this->assertSame(1, $report['movement_count']);
        $this->assertSame('Divisi A', $report['filters']['division']);
        $this->assertEqualsWithDelta(5.0, $report['total_quantity'], 0.001);
        $this->assertSame([$matching->getKey()], $report['movements']->modelKeys());
        $this->assertNotContains($otherDivisionMovement->getKey(), $report['movements']->modelKeys());
    }

    public function test_report_follows_the_batch_and_date_range_filters(): void
    {
        $batch = ProductionBatch::factory()->create(['batch_code' => 'BATCH-001']);
        $otherBatch = ProductionBatch::factory()->create(['batch_code' => 'BATCH-002']);
        $item = Item::factory()->create();

        $matching = $this->movement($item, 4, [
            'production_batch_id' => $batch->getKey(),
            'occurred_at' => '2026-01-15 08:00:00',
        ]);
        $otherBatchMovement = $this->movement($item, 6, [
            'production_batch_id' => $otherBatch->getKey(),
            'occurred_at' => '2026-01-16 08:00:00',
        ]);
        $outsideRange = $this->movement($item, 2, [
            'production_batch_id' => $batch->getKey(),
            'occurred_at' => '2026-02-15 08:00:00',
        ]);

        $report = app(ProductionOutputReportService::class)->build([
            'production_batch_id' => $batch->getKey(),
            'from' => '2026-01-01',
            'until' => '2026-01-31',
        ]);

        $this->assertSame('BATCH-001', $report['filters']['batch']);
        $this->assertSame([$matching->getKey()], $report['movements']->modelKeys());
        $this->assertNotContains($otherBatchMovement->getKey(), $report['movements']->modelKeys());
        $this->assertNotContains($outsideRange->getKey(), $report['movements']->modelKeys());
    }

    public function test_report_follows_the_warehouse_filter(): void
    {
        $warehouse = Warehouse::factory()->create(['name' => 'Gudang Hasil A']);
        $otherWarehouse = Warehouse::factory()->create(['name' => 'Gudang Hasil B']);
        $item = Item::factory()->create();

        $matching = $this->movement($item, 4, ['warehouse_id' => $warehouse->getKey()]);
        $other = $this->movement($item, 6, ['warehouse_id' => $otherWarehouse->getKey()]);

        $report = app(ProductionOutputReportService::class)->build([
            'warehouse_id' => $warehouse->getKey(),
        ]);

        $this->assertSame('Gudang Hasil A', $report['filters']['warehouse']);
        $this->assertSame([$matching->getKey()], $report['movements']->modelKeys());
        $this->assertNotContains($other->getKey(), $report['movements']->modelKeys());
    }

    public function test_page_warehouse_filter_is_carried_to_the_report_and_export_urls(): void
    {
        $warehouse = Warehouse::factory()->create(['name' => 'Gudang Hasil A']);
        $this->movement(Item::factory()->create(), 4, ['warehouse_id' => $warehouse->getKey()]);

        $page = Livewire::test(ProductionOutputSummary::class)
            ->assertTableFilterExists('warehouse_id')
            ->filterTable('warehouse_id', $warehouse->getKey())
            ->instance();

        $this->assertStringContainsString('warehouse_id='.$warehouse->getKey(), $page->getReportUrl());
        $this->assertStringContainsString('warehouse_id='.$warehouse->getKey(), $page->getExportUrl());
    }

    public function test_report_follows_the_table_search(): void
    {
        $matching = $this->movement(Item::factory()->create(['item_name' => 'Helm Full Face']), 4);
        $other = $this->movement(Item::factory()->create(['item_name' => 'Visor Bening']), 6);

        $report = app(ProductionOutputReportService::class)->build(['search' => 'Full Face']);

        $this->assertSame('Full Face', $report['filters']['search']);
        $this->assertSame([$matching->getKey()], $report['movements']->modelKeys());
        $this->assertNotContains($other->getKey(), $report['movements']->modelKeys());
    }

    public function test_report_search_matches_the_producing_division(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi Pre Assembly']);

        $matching = $this->movement(Item::factory()->create(), 4, ['division_id' => $division->getKey()]);
        $other = $this->movement(Item::factory()->create(), 6);

        $report = app(ProductionOutputReportService::class)->build(['search' => 'Pre Assembly']);

        $this->assertSame([$matching->getKey()], $report['movements']->modelKeys());
        $this->assertNotContains($other->getKey(), $report['movements']->modelKeys());
    }

    public function test_report_summarises_the_quantity_per_division(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $item = Item::factory()->create();
        $this->movement($item, 4, ['division_id' => $division->getKey()]);
        $this->movement($item, 6, ['division_id' => $division->getKey()]);
        $this->movement(Item::factory()->create(), 3, ['division_id' => $otherDivision->getKey()]);

        $report = app(ProductionOutputReportService::class)->build([]);

        $divisions = collect($report['divisions'])->keyBy('division');

        $this->assertSame(['Divisi A', 'Divisi B'], $divisions->keys()->all());
        $this->assertEqualsWithDelta(10.0, $divisions['Divisi A']['quantity'], 0.001);
        $this->assertSame(2, $divisions['Divisi A']['movements']);
        $this->assertEqualsWithDelta(3.0, $divisions['Divisi B']['quantity'], 0.001);
        $this->assertEqualsWithDelta(13.0, $report['total_quantity'], 0.001);
    }

    public function test_report_summarises_the_grand_total_per_item(): void
    {
        $uom = Uom::factory()->create(['code' => 'PCS']);
        $item = Item::factory()->create([
            'item_code' => 'HELM-A',
            'item_name' => 'Helm A',
            'base_uom_id' => $uom->getKey(),
        ]);
        $otherItem = Item::factory()->create([
            'item_code' => 'HELM-B',
            'item_name' => 'Helm B',
        ]);

        $this->movement($item, 4);
        $this->movement($item, 6);
        $this->movement($otherItem, 3);

        $report = app(ProductionOutputReportService::class)->build([]);
        $items = collect($report['items'])->keyBy('item_code');

        $this->assertSame(['HELM-A', 'HELM-B'], $items->keys()->all());
        $this->assertSame('Helm A', $items['HELM-A']['item_name']);
        $this->assertSame('PCS', $items['HELM-A']['uom']);
        $this->assertEqualsWithDelta(10.0, $items['HELM-A']['quantity'], 0.001);
        $this->assertSame(2, $items['HELM-A']['movements']);
        $this->assertEqualsWithDelta(3.0, $items['HELM-B']['quantity'], 0.001);
        $this->assertSame(1, $items['HELM-B']['movements']);
    }

    public function test_report_document_renders_only_the_filtered_content(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $this->movement(Item::factory()->create(['item_code' => 'HELM-A']), 5, [
            'division_id' => $division->getKey(),
        ]);
        $this->movement(Item::factory()->create(['item_code' => 'HELM-B']), 8, [
            'division_id' => $otherDivision->getKey(),
        ]);

        $report = app(ProductionOutputReportService::class)->build([
            'division_id' => $division->getKey(),
        ]);

        $html = view('pdf.production-output-report', $report)->render();

        $this->assertStringContainsString('Laporan Hasil Produksi', $html);
        $this->assertStringContainsString('Rekap per divisi', $html);
        $this->assertStringContainsString('Grand total per barang', $html);
        $this->assertStringContainsString('Divisi A', $html);
        $this->assertStringContainsString('HELM-A', $html);
        $this->assertStringNotContainsString('Divisi B', $html);
        $this->assertStringNotContainsString('HELM-B', $html);
    }

    public function test_report_document_shows_an_empty_state_without_movements(): void
    {
        $report = app(ProductionOutputReportService::class)->build([]);

        $html = view('pdf.production-output-report', $report)->render();

        $this->assertStringContainsString('Tidak ada hasil produksi', $html);
        $this->assertStringNotContainsString('Rekap per divisi', $html);
        $this->assertStringNotContainsString('Grand total per barang', $html);
        $this->assertStringNotContainsString('Rincian hasil produksi', $html);
    }

    public function test_page_shows_the_report_action_and_carries_the_active_filters(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $this->movement(Item::factory()->create(), 4, ['division_id' => $division->getKey()]);

        $page = Livewire::test(ProductionOutputSummary::class)
            ->assertActionExists('report')
            ->filterTable('division_id', $division->getKey())
            ->instance();

        $reportUrl = $page->getReportUrl();

        $this->assertStringContainsString(route('filament.admin.production-output.report'), $reportUrl);
        $this->assertStringContainsString('division_id='.$division->getKey(), $reportUrl);
    }

    public function test_page_shows_the_excel_action_and_carries_the_active_filters(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $this->movement(Item::factory()->create(), 4, ['division_id' => $division->getKey()]);

        $page = Livewire::test(ProductionOutputSummary::class)
            ->assertActionExists('excel')
            ->filterTable('division_id', $division->getKey())
            ->instance();

        $exportUrl = $page->getExportUrl();

        $this->assertStringContainsString(route('filament.admin.production-output.excel'), $exportUrl);
        $this->assertStringContainsString('division_id='.$division->getKey(), $exportUrl);
    }

    public function test_authenticated_user_can_download_the_excel_report(): void
    {
        $this->movement(Item::factory()->create(), 4);

        $response = $this->get(route('filament.admin.production-output.excel'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_excel_report_matches_the_pdf_sections_and_filters(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $this->movement(Item::factory()->create([
            'item_code' => 'HELM-A',
            'item_name' => 'Helm A',
        ]), 4, ['division_id' => $division->getKey()]);
        $this->movement(Item::factory()->create([
            'item_code' => 'HELM-B',
            'item_name' => 'Helm B',
        ]), 9, ['division_id' => $otherDivision->getKey()]);

        $report = app(ProductionOutputReportService::class)->build([
            'division_id' => $division->getKey(),
        ]);
        $report['generated_by'] = 'Admin Gudang';

        $content = $this->reportText($report);

        $this->assertStringContainsString('LAPORAN HASIL PRODUKSI', $content);
        $this->assertStringContainsString('REKAP PER DIVISI', $content);
        $this->assertStringContainsString('GRAND TOTAL PER BARANG', $content);
        $this->assertStringContainsString('RINCIAN HASIL PRODUKSI', $content);
        $this->assertStringContainsString('Total seluruh divisi', $content);
        $this->assertStringContainsString('Divisi A', $content);
        $this->assertStringContainsString('HELM-A', $content);
        $this->assertStringContainsString('oleh Admin Gudang', $content);
        $this->assertStringNotContainsString('Divisi B', $content);
        $this->assertStringNotContainsString('HELM-B', $content);
    }

    public function test_excel_report_shows_an_empty_state_without_movements(): void
    {
        $report = app(ProductionOutputReportService::class)->build([]);

        $content = $this->reportText($report);

        $this->assertStringContainsString('Tidak ada hasil produksi', $content);
        $this->assertStringNotContainsString('REKAP PER DIVISI', $content);
        $this->assertStringNotContainsString('RINCIAN HASIL PRODUKSI', $content);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function reportText(array $report): string
    {
        return collect($this->reportRows($report))
            ->flatten()
            ->filter()
            ->map(fn (mixed $value): string => $value instanceof \DateTimeInterface
                ? $value->format('d/m/Y H:i')
                : (string) $value)
            ->implode(' | ');
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, array<int, mixed>>
     */
    private function reportRows(array $report): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'laporan-hasil-produksi');

        try {
            app(ProductionOutputReportExcelService::class)->write($report, $path);

            $reader = new Reader;
            $reader->open($path);

            $rows = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }

                break;
            }

            $reader->close();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function movement(Item $item, float $quantity, array $attributes = []): InventoryMovement
    {
        return InventoryMovement::factory()->create(array_merge([
            'type' => InventoryMovement::TYPE_IN_PRODUCTION,
            'item_id' => $item->getKey(),
            'warehouse_id' => Warehouse::factory()->create()->getKey(),
            'quantity' => $quantity,
            'occurred_at' => now(),
        ], $attributes));
    }
}
