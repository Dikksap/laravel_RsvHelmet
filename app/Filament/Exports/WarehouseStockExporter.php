<?php

namespace App\Filament\Exports;

use App\Models\InventoryBalance;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Carbon;

class WarehouseStockExporter extends Exporter
{
    protected static ?string $model = InventoryBalance::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('item.item_code')
                ->label('Kode barang'),
            ExportColumn::make('item.item_name')
                ->label('Nama barang'),
            ExportColumn::make('item.division.name')
                ->label('Divisi'),
            ExportColumn::make('item.category.name')
                ->label('Kategori'),
            ExportColumn::make('quantity_on_hand')
                ->label('Stok')
                ->formatStateUsing(fn (mixed $state): ?string => self::trimQuantity($state)),
            ExportColumn::make('minimum_quantity')
                ->label('Stok minimum')
                ->formatStateUsing(fn (mixed $state): ?string => self::trimQuantity($state)),
            ExportColumn::make('stock_status')
                ->label('Status')
                ->state(fn (InventoryBalance $record): string => match ($record->stock_status) {
                    'out' => 'Habis',
                    'low' => 'Menipis',
                    default => 'Aman',
                }),
            ExportColumn::make('last_counted_at')
                ->label('Terakhir dihitung')
                ->formatStateUsing(fn (mixed $state): ?string => blank($state)
                    ? null
                    : Carbon::parse($state)->format('d/m/Y H:i')),
        ];
    }

    /**
     * Run exports synchronously so they work without a queue worker.
     * Remove this override and run `php artisan queue:work` for large exports.
     */
    public function getJobConnection(): ?string
    {
        return 'sync';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Ekspor stok gudang selesai: '
            .number_format($export->successful_rows)
            .' baris berhasil diekspor.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '
                .number_format($failedRowsCount)
                .' baris gagal diekspor.';
        }

        return $body;
    }

    private static function trimQuantity(mixed $state): ?string
    {
        if (blank($state)) {
            return null;
        }

        $value = (string) $state;

        if (! str_contains($value, '.')) {
            return $value;
        }

        return rtrim(rtrim($value, '0'), '.');
    }
}
