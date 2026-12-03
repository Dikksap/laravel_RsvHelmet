<?php

namespace App\Filament\Pages;

use App\Models\Division;
use App\Models\InventoryMovement;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class ProductionOutputSummary extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?string $navigationLabel = 'Daftar Hasil Produksi';

    protected static ?string $title = 'Daftar Hasil Produksi';

    protected static ?string $slug = 'daftar-hasil-produksi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = 18;

    protected string $view = 'filament.pages.production-output-summary';

    public function getSubheading(): ?string
    {
        return 'Daftar hasil produksi yang sudah masuk ke gudang hasil, dikelompokkan per divisi yang membuatnya. Kolom "Dibuat oleh" diambil dari divisi yang dipilih saat mencatat hasil produksi.';
    }

    /**
     * @return array<int, Action>
     */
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
            Action::make('record')
                ->label('Catat hasil produksi')
                ->icon('heroicon-o-beaker')
                ->url(fn (): string => ProductionOutput::getUrl()),
        ];
    }

    /**
     * Laporan PDF mengikuti filter, pencarian, dan urutan tabel yang aktif.
     */
    public function getReportUrl(): string
    {
        return route('filament.admin.production-output.report', $this->reportFilters());
    }

    /**
     * Ekspor Excel memakai filter dan pencarian yang sama dengan laporan PDF.
     */
    public function getExportUrl(): string
    {
        return route('filament.admin.production-output.excel', $this->reportFilters());
    }

    /**
     * @return array<string, string>
     */
    private function reportFilters(): array
    {
        return array_filter([
            'division_id' => $this->tableFilters['division_id']['value'] ?? null,
            'production_batch_id' => $this->tableFilters['production_batch_id']['value'] ?? null,
            'warehouse_id' => $this->tableFilters['warehouse_id']['value'] ?? null,
            'from' => $this->tableFilters['occurred_at']['from'] ?? null,
            'until' => $this->tableFilters['occurred_at']['until'] ?? null,
            'search' => $this->getTableSearch(),
        ], fn (mixed $value): bool => filled($value));
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => InventoryMovement::query()
                ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
                ->with(['division', 'item.division', 'item.baseUom', 'warehouse', 'productionBatch']))
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Waktu')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('division.name')
                    ->label('Dibuat oleh')
                    ->placeholder('—')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('item.division.name')
                    ->label('Divisi Barang')
                    ->placeholder('—')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('productionBatch.batch_code')
                    ->label('Batch')
                    ->placeholder('—')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('item.item_code')
                    ->label('Kode')
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.item_name')
                    ->label('Barang')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('quantity')
                    ->label('Hasil')
                    ->numeric(maxDecimalPlaces: 3)
                    ->alignEnd()
                    ->weight('bold')
                    ->color('success')
                    ->suffix(fn (InventoryMovement $record): ?string => $record->item?->baseUom?->code)
                    ->summarize(Sum::make()->label('Total')->numeric(maxDecimalPlaces: 3)),
                TextColumn::make('warehouse.name')
                    ->label('Gudang hasil')
                    ->placeholder('—')
                    ->searchable()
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
                SelectFilter::make('division_id')
                    ->label('Dibuat oleh')
                    ->options(fn (): array => Division::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->where('division_id', $data['value']),
                    )),
                SelectFilter::make('production_batch_id')
                    ->label('Batch')
                    ->relationship('productionBatch', 'batch_code')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('warehouse_id')
                    ->label('Gudang hasil')
                    ->options(fn (): array => Warehouse::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable(),
                Filter::make('occurred_at')
                    ->label('Rentang tanggal')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal')
                            ->placeholder('Semua tanggal'),
                        DatePicker::make('until')
                            ->label('Sampai tanggal')
                            ->placeholder('Semua tanggal'),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            filled($data['from'] ?? null),
                            fn (Builder $query): Builder => $query->whereDate('occurred_at', '>=', $data['from']),
                        )
                        ->when(
                            filled($data['until'] ?? null),
                            fn (Builder $query): Builder => $query->whereDate('occurred_at', '<=', $data['until']),
                        )),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada hasil produksi')
            ->emptyStateDescription('Hasil produksi akan muncul di sini setelah dicatat pada menu Hasil Produksi.');
    }

    /**
     * Total hasil produksi per divisi mengikuti filter, pencarian, dan urutan
     * tabel yang sedang aktif.
     *
     * @return array<int, array{division: string, quantity: float, movements: int}>
     */
    public function getDivisionSummaries(): array
    {
        $query = $this->getFilteredTableQuery();

        if ($query === null) {
            return [];
        }

        return DB::query()
            ->fromSub($query->toBase(), 'outputs')
            ->leftJoin('divisions', 'divisions.id', '=', 'outputs.division_id')
            ->groupBy('divisions.name')
            ->orderBy('divisions.name')
            ->selectRaw('coalesce(divisions.name, ?) as division_name', ['—'])
            ->selectRaw('coalesce(sum(outputs.quantity), 0) as total_quantity')
            ->selectRaw('count(*) as movement_count')
            ->get()
            ->map(fn (object $row): array => [
                'division' => (string) $row->division_name,
                'quantity' => (float) $row->total_quantity,
                'movements' => (int) $row->movement_count,
            ])
            ->all();
    }
}
