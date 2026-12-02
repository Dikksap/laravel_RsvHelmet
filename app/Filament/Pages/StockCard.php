<?php

namespace App\Filament\Pages;

use App\Models\Division;
use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use UnitEnum;

class StockCard extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Gudang';

    protected static ?string $navigationLabel = 'Kartu Stok';

    protected static ?string $title = 'Kartu Stok';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.pages.stock-card';

    public function getSubheading(): ?string
    {
        return 'Riwayat keluar-masuk barang beserta saldo berjalan. Pilih satu barang dan satu gudang pada filter agar kartu stok mudah dibaca.';
    }

    /**
     * Ringkasan kartu stok untuk barang dan gudang yang sedang dipilih.
     *
     * @return array{
     *     transactions: int,
     *     total_in: float,
     *     total_out: float,
     *     current_stock: float,
     *     item: ?Item,
     *     warehouse: ?Warehouse,
     * }
     */
    public function getStockCardSummary(): array
    {
        $itemId = $this->getTableFilterFormState('item_id')['value'] ?? null;
        $warehouseId = $this->getTableFilterFormState('warehouse_id')['value'] ?? null;

        $item = filled($itemId) ? Item::query()->find($itemId) : null;
        $warehouse = filled($warehouseId) ? Warehouse::query()->find($warehouseId) : null;

        $summary = [
            'transactions' => 0,
            'total_in' => 0.0,
            'total_out' => 0.0,
            'current_stock' => 0.0,
            'item' => $item,
            'warehouse' => $warehouse,
        ];

        $query = $this->getFilteredTableQuery();

        if ($query !== null) {
            $incomingTypes = $this->incomingTypesSql();

            $totals = DB::query()
                ->fromSub($query->toBase(), 'stock_card')
                ->selectRaw('count(*) as transactions')
                ->selectRaw("coalesce(sum(case when type in ({$incomingTypes}) then quantity else 0 end), 0) as total_in")
                ->selectRaw("coalesce(sum(case when type not in ({$incomingTypes}) then quantity else 0 end), 0) as total_out")
                ->first();

            if ($totals !== null) {
                $summary['transactions'] = (int) $totals->transactions;
                $summary['total_in'] = (float) $totals->total_in;
                $summary['total_out'] = (float) $totals->total_out;
            }
        }

        $summary['current_stock'] = (float) InventoryBalance::query()
            ->when($item !== null, fn (Builder $query): Builder => $query->where('item_id', $item->getKey()))
            ->when($warehouse !== null, fn (Builder $query): Builder => $query->where('warehouse_id', $warehouse->getKey()))
            ->sum('quantity_on_hand');

        return $summary;
    }

    /**
     * Daftar jenis transaksi masuk dalam bentuk literal SQL.
     */
    protected function incomingTypesSql(): string
    {
        return implode(', ', array_map(
            fn (string $type): string => "'{$type}'",
            InventoryMovement::incomingTypes(),
        ));
    }

    public function table(Table $table): Table
    {
        $incomingTypes = $this->incomingTypesSql();

        return $table
            ->query(
                InventoryMovement::query()
                    ->select('inventory_movements.*')
                    ->selectRaw(
                        "SUM(CASE WHEN inventory_movements.type IN ({$incomingTypes}) THEN inventory_movements.quantity ELSE -inventory_movements.quantity END) OVER (PARTITION BY inventory_movements.item_id, inventory_movements.warehouse_id ORDER BY inventory_movements.occurred_at, inventory_movements.id) AS running_balance"
                    )
            )
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i')
                    ->description(fn (InventoryMovement $record): ?string => $record->occurred_at?->diffForHumans())
                    ->sortable(),
                TextColumn::make('item.item_code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.item_name')
                    ->label('Barang')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('item.division.name')
                    ->label('Divisi')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => InventoryMovement::typeOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => in_array($state, InventoryMovement::incomingTypes(), true) ? 'success' : 'danger'),
                TextColumn::make('quantity_in')
                    ->label('Masuk')
                    ->state(fn (InventoryMovement $record): ?string => $record->isIncoming()
                        ? Number::format((float) $record->quantity, maxPrecision: 3, locale: app()->getLocale())
                        : null)
                    ->placeholder('—')
                    ->color('success')
                    ->weight('semibold')
                    ->alignEnd(),
                TextColumn::make('quantity_out')
                    ->label('Keluar')
                    ->state(fn (InventoryMovement $record): ?string => $record->isIncoming()
                        ? null
                        : Number::format((float) $record->quantity, maxPrecision: 3, locale: app()->getLocale()))
                    ->placeholder('—')
                    ->color('danger')
                    ->weight('semibold')
                    ->alignEnd(),
                TextColumn::make('running_balance')
                    ->label('Saldo stok')
                    ->numeric(maxDecimalPlaces: 3)
                    ->weight('bold')
                    ->alignEnd()
                    ->tooltip('Sisa stok barang ini di gudang tersebut setelah transaksi pada baris tersebut.'),
                TextColumn::make('productionBatch.batch_code')
                    ->label('Batch')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('reference')
                    ->label('Referensi')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('note')
                    ->label('Catatan')
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('item_id')
                    ->label('Barang')
                    ->options(fn (): array => Item::query()
                        ->where('is_stockable', true)
                        ->orderBy('item_name')
                        ->get()
                        ->mapWithKeys(fn (Item $item): array => [$item->id => "{$item->item_code} — {$item->item_name}"])
                        ->all())
                    ->searchable(),
                SelectFilter::make('division_id')
                    ->label('Divisi')
                    ->options(fn (): array => Division::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'item',
                            fn (Builder $query): Builder => $query->where('division_id', $data['value']),
                        ),
                    )),
                SelectFilter::make('warehouse_id')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name'),
                SelectFilter::make('production_batch_id')
                    ->label('Batch produksi')
                    ->relationship('productionBatch', 'batch_code')
                    ->searchable()
                    ->preload(),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->paginated([25, 50, 100])
            ->emptyStateHeading('Belum ada transaksi stok')
            ->emptyStateDescription('Transaksi yang dicatat lewat menu Transaksi Stok akan muncul di sini.');
    }
}
