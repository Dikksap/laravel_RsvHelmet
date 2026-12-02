<?php

namespace Tests\Feature;

use App\Filament\Resources\InventoryMovements\Pages\ListInventoryMovements;
use App\Models\Division;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockTransactionReportExcelService;
use App\Services\StockTransactionReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class StockTransactionReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_authenticated_user_can_download_the_stock_transaction_report(): void
    {
        $this->movement(Item::factory()->create(), InventoryMovement::TYPE_IN_PURCHASE, 4);

        $response = $this->get(route('filament.admin.stock-transactions.report'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_guest_is_redirected_to_the_panel_login(): void
    {
        Auth::logout();

        $this->get(route('filament.admin.stock-transactions.report'))
            ->assertRedirectContains('/admin/login');
    }

    public function test_report_follows_the_type_warehouse_and_division_filters(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);
        $warehouse = Warehouse::factory()->create(['name' => 'Gudang A']);
        $otherWarehouse = Warehouse::factory()->create(['name' => 'Gudang B']);

        $matching = $this->movement(Item::factory()->withDivision($division)->create(), InventoryMovement::TYPE_IN_PURCHASE, 5, [
            'warehouse_id' => $warehouse->getKey(),
        ]);
        $otherType = $this->movement(Item::factory()->withDivision($division)->create(), InventoryMovement::TYPE_OUT_OTHER, 3, [
            'warehouse_id' => $warehouse->getKey(),
        ]);
        $otherWarehouseMovement = $this->movement(Item::factory()->withDivision($division)->create(), InventoryMovement::TYPE_IN_PURCHASE, 2, [
            'warehouse_id' => $otherWarehouse->getKey(),
        ]);
        $otherDivisionMovement = $this->movement(Item::factory()->withDivision($otherDivision)->create(), InventoryMovement::TYPE_IN_PURCHASE, 7, [
            'warehouse_id' => $warehouse->getKey(),
        ]);

        $report = app(StockTransactionReportService::class)->build([
            'division_id' => $division->getKey(),
            'type' => InventoryMovement::TYPE_IN_PURCHASE,
            'warehouse_id' => $warehouse->getKey(),
        ]);

        $this->assertSame(1, $report['movement_count']);
        $this->assertSame('Divisi A', $report['filters']['division']);
        $this->assertSame('Masuk — Pembelian', $report['filters']['type']);
        $this->assertSame('Gudang A', $report['filters']['warehouse']);
        $this->assertSame([$matching->getKey()], $report['movements']->modelKeys());
        $this->assertNotContains($otherType->getKey(), $report['movements']->modelKeys());
        $this->assertNotContains($otherWarehouseMovement->getKey(), $report['movements']->modelKeys());
        $this->assertNotContains($otherDivisionMovement->getKey(), $report['movements']->modelKeys());
    }

    public function test_report_follows_the_date_range_filter(): void
    {
        $item = Item::factory()->create();

        $matching = $this->movement($item, InventoryMovement::TYPE_IN_PURCHASE, 4, [
            'occurred_at' => '2026-01-15 08:00:00',
        ]);
        $beforeRange = $this->movement($item, InventoryMovement::TYPE_IN_PURCHASE, 2, [
            'occurred_at' => '2025-12-31 08:00:00',
        ]);
        $afterRange = $this->movement($item, InventoryMovement::TYPE_IN_PURCHASE, 3, [
            'occurred_at' => '2026-02-01 08:00:00',
        ]);

        $report = app(StockTransactionReportService::class)->build([
            'from' => '2026-01-01',
            'until' => '2026-01-31',
        ]);

        $this->assertSame('01 Jan 2026 – 31 Jan 2026', $report['period']);
        $this->assertSame([$matching->getKey()], $report['movements']->modelKeys());
        $this->assertNotContains($beforeRange->getKey(), $report['movements']->modelKeys());
        $this->assertNotContains($afterRange->getKey(), $report['movements']->modelKeys());
    }

    public function test_report_follows_the_table_search(): void
    {
        $matching = $this->movement(Item::factory()->create(['item_name' => 'Helm Full Face']), InventoryMovement::TYPE_IN_PURCHASE, 4);
        $other = $this->movement(Item::factory()->create(['item_name' => 'Visor Bening']), InventoryMovement::TYPE_IN_PURCHASE, 6);

        $report = app(StockTransactionReportService::class)->build(['search' => 'Full Face']);

        $this->assertSame('Full Face', $report['filters']['search']);
        $this->assertSame([$matching->getKey()], $report['movements']->modelKeys());
        $this->assertNotContains($other->getKey(), $report['movements']->modelKeys());
    }

    public function test_report_summarises_incoming_and_outgoing_per_type_and_warehouse(): void
    {
        $firstWarehouse = Warehouse::factory()->create(['name' => 'Gudang A']);
        $secondWarehouse = Warehouse::factory()->create(['name' => 'Gudang B']);
        $item = Item::factory()->create();

        $this->movement($item, InventoryMovement::TYPE_IN_PURCHASE, 10, ['warehouse_id' => $firstWarehouse->getKey()]);
        $this->movement($item, InventoryMovement::TYPE_OUT_OTHER, 4, ['warehouse_id' => $firstWarehouse->getKey()]);
        $this->movement($item, InventoryMovement::TYPE_IN_PURCHASE, 6, ['warehouse_id' => $secondWarehouse->getKey()]);

        $report = app(StockTransactionReportService::class)->build([]);

        $types = collect($report['types'])->keyBy('type');
        $this->assertSame(['in_purchase', 'out_other'], $types->keys()->all());
        $this->assertSame('Masuk — Pembelian', $types['in_purchase']['label']);
        $this->assertEqualsWithDelta(16.0, $types['in_purchase']['incoming'], 0.001);
        $this->assertEqualsWithDelta(0.0, $types['in_purchase']['outgoing'], 0.001);
        $this->assertSame(2, $types['in_purchase']['movements']);
        $this->assertEqualsWithDelta(4.0, $types['out_other']['outgoing'], 0.001);

        $warehouses = collect($report['warehouses'])->keyBy('warehouse');
        $this->assertSame(['Gudang A', 'Gudang B'], $warehouses->keys()->all());
        $this->assertEqualsWithDelta(10.0, $warehouses['Gudang A']['incoming'], 0.001);
        $this->assertEqualsWithDelta(4.0, $warehouses['Gudang A']['outgoing'], 0.001);
        $this->assertEqualsWithDelta(6.0, $warehouses['Gudang B']['incoming'], 0.001);

        $this->assertEqualsWithDelta(16.0, $report['total_incoming'], 0.001);
        $this->assertEqualsWithDelta(4.0, $report['total_outgoing'], 0.001);
    }

    public function test_page_shows_the_report_and_excel_actions_carrying_the_active_filters(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $warehouse = Warehouse::factory()->create(['name' => 'Gudang A']);
        $this->movement(Item::factory()->withDivision($division)->create(), InventoryMovement::TYPE_IN_PURCHASE, 4, [
            'warehouse_id' => $warehouse->getKey(),
        ]);

        $page = Livewire::test(ListInventoryMovements::class)
            ->assertActionExists('report')
            ->assertActionExists('excel')
            ->assertTableFilterExists('occurred_at')
            ->filterTable('division_id', $division->getKey())
            ->filterTable('warehouse_id', $warehouse->getKey())
            ->filterTable('occurred_at', ['from' => '2026-01-01', 'until' => '2026-01-31'])
            ->instance();

        $reportUrl = $page->getReportUrl();
        $this->assertStringContainsString(route('filament.admin.stock-transactions.report'), $reportUrl);
        $this->assertStringContainsString('division_id='.$division->getKey(), $reportUrl);
        $this->assertStringContainsString('warehouse_id='.$warehouse->getKey(), $reportUrl);
        $this->assertStringContainsString('from=2026-01-01', $reportUrl);
        $this->assertStringContainsString('until=2026-01-31', $reportUrl);

        $exportUrl = $page->getExportUrl();
        $this->assertStringContainsString(route('filament.admin.stock-transactions.excel'), $exportUrl);
        $this->assertStringContainsString('division_id='.$division->getKey(), $exportUrl);
        $this->assertStringContainsString('from=2026-01-01', $exportUrl);
    }

    public function test_report_document_renders_only_the_filtered_content(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $this->movement(Item::factory()->withDivision($division)->create(['item_code' => 'HELM-A']), InventoryMovement::TYPE_IN_PURCHASE, 5);
        $this->movement(Item::factory()->withDivision($otherDivision)->create(['item_code' => 'HELM-B']), InventoryMovement::TYPE_OUT_OTHER, 8);

        $report = app(StockTransactionReportService::class)->build([
            'division_id' => $division->getKey(),
        ]);

        $html = view('pdf.stock-transaction-report', $report)->render();

        $this->assertStringContainsString('Laporan Transaksi Stok', $html);
        $this->assertStringContainsString('Rekap per jenis transaksi', $html);
        $this->assertStringContainsString('Rekap per gudang', $html);
        $this->assertStringContainsString('Rincian transaksi stok', $html);
        $this->assertStringContainsString('Divisi A', $html);
        $this->assertStringContainsString('HELM-A', $html);
        $this->assertStringNotContainsString('Divisi B', $html);
        $this->assertStringNotContainsString('HELM-B', $html);
    }

    public function test_report_document_shows_an_empty_state_without_movements(): void
    {
        $report = app(StockTransactionReportService::class)->build([]);

        $html = view('pdf.stock-transaction-report', $report)->render();

        $this->assertStringContainsString('Tidak ada transaksi stok', $html);
        $this->assertStringNotContainsString('Rekap per jenis transaksi', $html);
        $this->assertStringNotContainsString('Rekap per gudang', $html);
        $this->assertStringNotContainsString('Rincian transaksi stok', $html);
    }

    public function test_authenticated_user_can_download_the_excel_report(): void
    {
        $this->movement(Item::factory()->create(), InventoryMovement::TYPE_IN_PURCHASE, 4);

        $response = $this->get(route('filament.admin.stock-transactions.excel'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', (string) $response->streamedContent());
    }

    public function test_excel_report_matches_the_pdf_sections_and_filters(): void
    {
        $division = Division::factory()->create(['name' => 'Divisi A']);
        $otherDivision = Division::factory()->create(['name' => 'Divisi B']);

        $this->movement(Item::factory()->withDivision($division)->create([
            'item_code' => 'HELM-A',
            'item_name' => 'Helm A',
        ]), InventoryMovement::TYPE_IN_PURCHASE, 4);
        $this->movement(Item::factory()->withDivision($otherDivision)->create([
            'item_code' => 'HELM-B',
            'item_name' => 'Helm B',
        ]), InventoryMovement::TYPE_OUT_OTHER, 9);

        $report = app(StockTransactionReportService::class)->build([
            'division_id' => $division->getKey(),
        ]);
        $report['generated_by'] = 'Admin Gudang';

        $content = $this->reportText($report);

        $this->assertStringContainsString('LAPORAN TRANSAKSI STOK', $content);
        $this->assertStringContainsString('REKAP PER JENIS TRANSAKSI', $content);
        $this->assertStringContainsString('REKAP PER GUDANG', $content);
        $this->assertStringContainsString('RINCIAN TRANSAKSI STOK', $content);
        $this->assertStringContainsString('Total seluruh transaksi', $content);
        $this->assertStringContainsString('Divisi A', $content);
        $this->assertStringContainsString('HELM-A', $content);
        $this->assertStringContainsString('oleh Admin Gudang', $content);
        $this->assertStringNotContainsString('Divisi B', $content);
        $this->assertStringNotContainsString('HELM-B', $content);
    }

    public function test_excel_report_shows_an_empty_state_without_movements(): void
    {
        $report = app(StockTransactionReportService::class)->build([]);

        $content = $this->reportText($report);

        $this->assertStringContainsString('Tidak ada transaksi stok', $content);
        $this->assertStringNotContainsString('REKAP PER JENIS TRANSAKSI', $content);
        $this->assertStringNotContainsString('RINCIAN TRANSAKSI STOK', $content);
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
        $path = (string) tempnam(sys_get_temp_dir(), 'laporan-transaksi-stok');

        try {
            app(StockTransactionReportExcelService::class)->write($report, $path);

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
    private function movement(Item $item, string $type, float $quantity, array $attributes = []): InventoryMovement
    {
        return InventoryMovement::factory()->create(array_merge([
            'type' => $type,
            'item_id' => $item->getKey(),
            'warehouse_id' => Warehouse::factory()->create()->getKey(),
            'quantity' => $quantity,
            'occurred_at' => now(),
        ], $attributes));
    }
}
