<?php

namespace App\Filament\Resources\InventoryMovements\Pages;

use App\Filament\Resources\InventoryMovements\InventoryMovementResource;
use App\Filament\Resources\Pages\InfiniteScrollListRecords;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;

class ListInventoryMovements extends InfiniteScrollListRecords
{
    protected static string $resource = InventoryMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('report')
                ->label('Cetak laporan')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->openUrlInNewTab()
                ->url(fn (): string => $this->getReportUrl()),
            Action::make('excel')
                ->label('Ekspor Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->openUrlInNewTab()
                ->url(fn (): string => $this->getExportUrl()),
            CreateAction::make()->label('Catat transaksi'),
        ];
    }

    /**
     * Laporan PDF mengikuti filter, pencarian, dan rentang tanggal yang aktif.
     */
    public function getReportUrl(): string
    {
        return route('filament.admin.stock-transactions.report', $this->reportFilters());
    }

    /**
     * Ekspor Excel memakai filter dan pencarian yang sama dengan laporan PDF.
     */
    public function getExportUrl(): string
    {
        return route('filament.admin.stock-transactions.excel', $this->reportFilters());
    }

    /**
     * @return array<string, string>
     */
    private function reportFilters(): array
    {
        $tableFilters = $this->tableFilters ?? [];

        return array_filter([
            'division_id' => $tableFilters['division_id']['value'] ?? null,
            'type' => $tableFilters['type']['value'] ?? null,
            'warehouse_id' => $tableFilters['warehouse_id']['value'] ?? null,
            'item_id' => $tableFilters['item_id']['value'] ?? null,
            'vendor_id' => $tableFilters['vendor_id']['value'] ?? null,
            'production_batch_id' => $tableFilters['production_batch_id']['value'] ?? null,
            'from' => $tableFilters['occurred_at']['from'] ?? null,
            'until' => $tableFilters['occurred_at']['until'] ?? null,
            'search' => $this->getTableSearch(),
        ], fn (mixed $value): bool => filled($value));
    }
}
