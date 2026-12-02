<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ItemRequests\ItemRequestResource;
use App\Models\Item;
use App\Models\ItemRequestLine;
use App\Models\ItemRequestSetting;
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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class ItemRequestSummary extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Permintaan Barang';

    protected static ?string $navigationLabel = 'Rekap Barang Diminta';

    protected static ?string $title = 'Rekap Barang Diminta';

    protected static ?string $slug = 'rekap-barang-diminta';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.pages.item-request-summary';

    public function getSubheading(): ?string
    {
        return 'Rekap jumlah barang yang belum dan sudah disetujui beserta stok tersedia pada gudang yang dipilih. Barang permintaan yang belum dipetakan ke master barang tidak dihitung.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('itemRequests')
                ->label('Daftar permintaan')
                ->icon('heroicon-o-clipboard-document-list')
                ->color('gray')
                ->url(ItemRequestResource::getUrl()),
        ];
    }

    /**
     * Ringkasan mengikuti filter, pencarian, dan urutan tabel yang aktif.
     *
     * @return array{items: int, pending_quantity: float, approved_quantity: float, available_stock: float}
     */
    public function getSummaryStats(): array
    {
        $empty = [
            'items' => 0,
            'pending_quantity' => 0.0,
            'approved_quantity' => 0.0,
            'available_stock' => 0.0,
        ];

        $query = $this->getFilteredTableQuery();

        if ($query === null) {
            return $empty;
        }

        $summary = DB::query()
            ->fromSub($query->toBase(), 'request_summary')
            ->selectRaw('count(*) as items')
            ->selectRaw('coalesce(sum(pending_request_quantity), 0) as pending_quantity')
            ->selectRaw('coalesce(sum(approved_request_quantity), 0) as approved_quantity')
            ->selectRaw('coalesce(sum(available_stock), 0) as available_stock')
            ->first();

        if ($summary === null) {
            return $empty;
        }

        return [
            'items' => (int) $summary->items,
            'pending_quantity' => (float) $summary->pending_quantity,
            'approved_quantity' => (float) $summary->approved_quantity,
            'available_stock' => (float) $summary->available_stock,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getSummaryQuery())
            ->columns([
                TextColumn::make('item_code')
                    ->label('Kode')
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('Kode barang disalin')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item_name')
                    ->label('Barang')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('division.name')
                    ->label('Divisi')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('baseUom.code')
                    ->label('Satuan')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pending_request_quantity')
                    ->label('Belum disetujui')
                    ->numeric(maxDecimalPlaces: 3)
                    ->default(0)
                    ->sortable()
                    ->alignEnd()
                    ->weight('bold')
                    ->color(fn (Item $record): ?string => (float) ($record->pending_request_quantity ?? 0) > 0 ? 'warning' : null)
                    ->suffix(fn (Item $record): ?string => $record->baseUom?->code)
                    ->summarize(Sum::make()->label('Total')->numeric(maxDecimalPlaces: 3)),
                TextColumn::make('approved_request_quantity')
                    ->label('Sudah disetujui')
                    ->numeric(maxDecimalPlaces: 3)
                    ->default(0)
                    ->sortable()
                    ->alignEnd()
                    ->weight('bold')
                    ->color(fn (Item $record): ?string => (float) ($record->approved_request_quantity ?? 0) > 0 ? 'success' : null)
                    ->suffix(fn (Item $record): ?string => $record->baseUom?->code)
                    ->summarize(Sum::make()->label('Total')->numeric(maxDecimalPlaces: 3)),
                TextColumn::make('available_stock')
                    ->label('Stok tersedia')
                    ->numeric(maxDecimalPlaces: 3)
                    ->default(0)
                    ->sortable()
                    ->alignEnd()
                    ->weight('bold')
                    ->color(fn (Item $record): ?string => (float) ($record->available_stock ?? 0) > 0 ? null : 'danger')
                    ->suffix(fn (Item $record): ?string => $record->baseUom?->code)
                    ->tooltip('Stok pada gudang yang dipilih (default: gudang asal di Pengaturan Permintaan).')
                    ->summarize(Sum::make()->label('Total')->numeric(maxDecimalPlaces: 3)),
                TextColumn::make('rejected_request_quantity')
                    ->label('Ditolak')
                    ->numeric(maxDecimalPlaces: 3)
                    ->default(0)
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('warehouse_id')
                    ->label('Gudang stok')
                    ->options(fn (): array => Warehouse::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->multiple()
                    ->searchable()
                    ->default(fn (): array => array_values(array_filter([
                        ItemRequestSetting::resolveFor(null)?->warehouse_id,
                    ], fn (mixed $value): bool => filled($value))))
                    ->query(fn (Builder $query): Builder => $query),
                Filter::make('request_date')
                    ->label('Rentang tanggal pengajuan')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal')
                            ->placeholder('Semua tanggal'),
                        DatePicker::make('until')
                            ->label('Sampai tanggal')
                            ->placeholder('Semua tanggal'),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['from'] ?? null) || filled($data['until'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'itemRequestLines',
                            fn (Builder $query): Builder => $query->whereHas(
                                'request',
                                fn (Builder $query): Builder => $this->whereCreatedBetween(
                                    $query,
                                    $data['from'] ?? null,
                                    $data['until'] ?? null,
                                ),
                            ),
                        ),
                    )),
                SelectFilter::make('approval_status')
                    ->label('Status keputusan')
                    ->options([
                        ItemRequestLine::APPROVAL_PENDING => 'Belum disetujui',
                        ItemRequestLine::APPROVAL_APPROVED => 'Sudah disetujui',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        ItemRequestLine::APPROVAL_PENDING => $query->whereHas(
                            'itemRequestLines',
                            fn (Builder $query): Builder => $query->where('approval_status', ItemRequestLine::APPROVAL_PENDING),
                        ),
                        ItemRequestLine::APPROVAL_APPROVED => $query->whereHas(
                            'itemRequestLines',
                            fn (Builder $query): Builder => $query->where('approval_status', ItemRequestLine::APPROVAL_APPROVED),
                        ),
                        default => $query,
                    }),
                SelectFilter::make('division_id')
                    ->label('Divisi')
                    ->relationship('division', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->defaultSort('item_name')
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada barang yang diminta')
            ->emptyStateDescription('Barang akan muncul di sini setelah ada permintaan barang yang dipetakan ke master barang.');
    }

    protected function getSummaryQuery(): Builder
    {
        $warehouseIds = $this->getSelectedWarehouseIds();
        $dateRange = $this->getRequestDateRange();

        $constrainRequestDate = fn (Builder $query): Builder => $query->whereHas(
            'request',
            fn (Builder $query): Builder => $this->whereCreatedBetween(
                $query,
                $dateRange['from'],
                $dateRange['until'],
            ),
        );

        return Item::query()
            ->with(['baseUom', 'division'])
            ->whereHas('itemRequestLines')
            ->withSum(
                ['itemRequestLines as pending_request_quantity' => fn (Builder $query): Builder => $constrainRequestDate(
                    $query->where('approval_status', ItemRequestLine::APPROVAL_PENDING),
                )],
                'quantity',
            )
            ->withSum(
                ['itemRequestLines as approved_request_quantity' => fn (Builder $query): Builder => $constrainRequestDate(
                    $query->where('approval_status', ItemRequestLine::APPROVAL_APPROVED),
                )],
                'approved_quantity',
            )
            ->withSum(
                ['itemRequestLines as rejected_request_quantity' => fn (Builder $query): Builder => $constrainRequestDate(
                    $query->where('approval_status', ItemRequestLine::APPROVAL_REJECTED),
                )],
                'quantity',
            )
            ->withSum(
                ['inventoryBalances as available_stock' => fn (Builder $query): Builder => $query
                    ->when(
                        $warehouseIds !== [],
                        fn (Builder $query): Builder => $query->whereIn('warehouse_id', $warehouseIds),
                    )],
                'quantity_on_hand',
            );
    }

    /**
     * @return array{from: ?string, until: ?string}
     */
    protected function getRequestDateRange(): array
    {
        $state = $this->tableFilters['request_date'] ?? [];

        return [
            'from' => filled($state['from'] ?? null) ? (string) $state['from'] : null,
            'until' => filled($state['until'] ?? null) ? (string) $state['until'] : null,
        ];
    }

    protected function whereCreatedBetween(Builder $query, ?string $from, ?string $until): Builder
    {
        return $query
            ->when(
                filled($from),
                fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $from),
            )
            ->when(
                filled($until),
                fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $until),
            );
    }

    /**
     * The warehouse filter only scopes the available stock column; it does not
     * hide items that have no stock in the selected warehouses.
     *
     * @return array<int, string>
     */
    protected function getSelectedWarehouseIds(): array
    {
        $state = $this->tableFilters['warehouse_id'] ?? [];

        return array_values(array_filter([
            ...Arr::wrap($state['value'] ?? null),
            ...Arr::wrap($state['values'] ?? []),
        ], fn (mixed $value): bool => filled($value)));
    }
}
