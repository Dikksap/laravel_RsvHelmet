<?php

namespace App\Filament\Resources\ItemRequests;

use App\Filament\Resources\ItemRequests\Pages\EditItemRequest;
use App\Filament\Resources\ItemRequests\Pages\ListItemRequests;
use App\Filament\Resources\ItemRequests\RelationManagers\LinesRelationManager;
use App\Models\InventoryBalance;
use App\Models\ItemRequest;
use App\Models\ItemRequestLine;
use App\Models\ItemRequestSetting;
use App\Services\ItemRequestService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use UnitEnum;

class ItemRequestResource extends Resource
{
    protected static ?string $model = ItemRequest::class;

    protected static string|UnitEnum|null $navigationGroup = 'Permintaan Barang';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Daftar Permintaan';

    protected static ?string $modelLabel = 'Permintaan Barang';

    protected static ?string $pluralModelLabel = 'Permintaan Barang';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'code';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ItemRequest::query()
            ->where('status', ItemRequest::STATUS_PENDING)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Jumlah permintaan barang baru yang menunggu persetujuan.';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pemohon')
                    ->columns(2)
                    ->schema([
                        TextInput::make('requester_name')
                            ->label('Nama pemohon')
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('division_id')
                            ->label('Divisi')
                            ->relationship('division', 'name')
                            ->disabled()
                            ->dehydrated(false),
                        Textarea::make('note')
                            ->label('Catatan')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                    ]),
                Section::make('Status & persetujuan')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(ItemRequest::statusOptions())
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('approved_by')
                            ->label('Disetujui oleh')
                            ->relationship('approver', 'name')
                            ->placeholder('—')
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('warehouse_id')
                            ->label('Gudang asal')
                            ->relationship('warehouse', 'name')
                            ->placeholder('—')
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('destination_warehouse_id')
                            ->label('Gudang tujuan')
                            ->relationship('destinationWarehouse', 'name')
                            ->placeholder('—')
                            ->disabled()
                            ->dehydrated(false),
                        DateTimePicker::make('approved_at')
                            ->label('Disetujui pada')
                            ->disabled()
                            ->dehydrated(false),
                        DateTimePicker::make('rejected_at')
                            ->label('Ditolak pada')
                            ->disabled()
                            ->dehydrated(false),
                        Textarea::make('rejection_note')
                            ->label('Alasan penolakan')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable()
                    ->fontFamily(FontFamily::Mono),
                TextColumn::make('requester_name')
                    ->label('Pemohon')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('division.name')
                    ->label('Divisi')
                    ->sortable(),
                TextColumn::make('lines_count')
                    ->label('Jumlah barang')
                    ->counts('lines')
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ItemRequest::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        ItemRequest::STATUS_PENDING => 'warning',
                        ItemRequest::STATUS_PROCESSING => 'info',
                        ItemRequest::STATUS_COMPLETED => 'success',
                        ItemRequest::STATUS_PARTIAL => 'info',
                        ItemRequest::STATUS_REJECTED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('warehouse.name')
                    ->label('Gudang asal')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('destinationWarehouse.name')
                    ->label('Gudang tujuan')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('approver.name')
                    ->label('Disetujui oleh')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('approved_at')
                    ->label('Disetujui pada')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ItemRequest::statusOptions()),
                SelectFilter::make('division_id')
                    ->label('Divisi')
                    ->relationship('division', 'name'),
                SelectFilter::make('warehouse_id')
                    ->label('Gudang asal')
                    ->relationship('warehouse', 'name'),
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
                    ->query(fn (Builder $query, array $data): Builder => self::whereCreatedBetween(
                        $query,
                        $data['from'] ?? null,
                        $data['until'] ?? null,
                    ))
                    ->indicateUsing(function (array $state): array {
                        $indicators = [];

                        if (filled($state['from'] ?? null)) {
                            $indicators[] = 'Dari '.Carbon::parse($state['from'])->format('d/m/Y');
                        }

                        if (filled($state['until'] ?? null)) {
                            $indicators[] = 'Sampai '.Carbon::parse($state['until'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),
                SelectFilter::make('request_period')
                    ->label('Periode pengajuan')
                    ->options([
                        'today' => 'Hari ini',
                        'last_7_days' => '7 hari terakhir',
                        'last_30_days' => '30 hari terakhir',
                        'this_month' => 'Bulan ini',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => self::applyRequestPeriod($query, $data['value'] ?? null)),
            ])
            ->checkIfRecordIsSelectableUsing(fn (ItemRequest $record): bool => $record->isPending())
            ->recordActions([
                EditAction::make()
                    ->iconButton(),
                self::approveAction()
                    ->iconButton(),
                self::rejectAction()
                    ->iconButton(),
            ])
            ->bulkActions([
                self::approveBulkAction(),
            ])
            ->defaultSort('created_at', 'desc')
            ->infinite(perPage: 50);
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label('Setujui')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (ItemRequest $record): bool => $record->isPending())
            ->disabled(fn (): bool => ! self::settingsConfigured())
            ->tooltip(fn (): ?string => self::settingsConfigured()
                ? null
                : 'Atur gudang asal dan tujuan di menu Pengaturan Permintaan terlebih dahulu.')
            ->modalHeading('Setujui permintaan barang')
            ->modalDescription('Tentukan barang mana yang disetujui beserta jumlahnya. Barang yang tidak dicentang akan ditolak.')
            ->modalSubmitActionLabel('Simpan keputusan')
            ->modalWidth(Width::SixExtraLarge)
            ->fillForm(fn (ItemRequest $record): array => [
                'lines' => self::approvalLineDefaults($record),
            ])
            ->schema(fn (ItemRequest $record): array => self::approvalSchema(
                withRequestColumn: false,
                settings: self::settingsFor($record->division_id),
            ))
            ->action(function (ItemRequest $record, array $data, Action $action, Component $livewire): void {
                try {
                    app(ItemRequestService::class)->approve($record, $data);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('Permintaan gagal diproses')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->persistent()
                        ->send();

                    $action->halt();
                }

                self::refreshAfterAction($record, $livewire, [
                    'status',
                    'approved_by',
                    'warehouse_id',
                    'destination_warehouse_id',
                    'approved_at',
                    'rejected_by',
                    'rejected_at',
                    'rejection_note',
                ]);

                Notification::make()
                    ->success()
                    ->title('Keputusan persetujuan disimpan')
                    ->body(match ($record->status) {
                        ItemRequest::STATUS_COMPLETED => 'Semua barang disetujui dan stok sudah dipindahkan.',
                        ItemRequest::STATUS_PARTIAL => 'Sebagian barang disetujui. Stok barang yang disetujui sudah dipindahkan.',
                        ItemRequest::STATUS_REJECTED => 'Semua barang ditolak. Stok gudang tidak berubah.',
                        default => 'Keputusan persetujuan sudah disimpan.',
                    })
                    ->send();
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('reject')
            ->label('Tolak')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (ItemRequest $record): bool => $record->isPending())
            ->modalHeading('Tolak permintaan barang')
            ->modalDescription('Permintaan akan ditandai ditolak. Stok gudang tidak berubah.')
            ->modalSubmitActionLabel('Tolak permintaan')
            ->schema([
                Textarea::make('rejection_note')
                    ->label('Alasan penolakan')
                    ->rows(3)
                    ->required(),
            ])
            ->action(function (ItemRequest $record, array $data, Action $action, Component $livewire): void {
                try {
                    app(ItemRequestService::class)->reject($record, (string) ($data['rejection_note'] ?? ''));
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('Permintaan gagal ditolak')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->persistent()
                        ->send();

                    $action->halt();
                }

                self::refreshAfterAction($record, $livewire, [
                    'status',
                    'rejected_by',
                    'rejected_at',
                    'rejection_note',
                ]);

                Notification::make()
                    ->success()
                    ->title('Permintaan ditolak')
                    ->body('Permintaan ditandai ditolak tanpa mengubah stok gudang.')
                    ->send();
            });
    }

    public static function approveBulkAction(): BulkAction
    {
        return BulkAction::make('approve_selected')
            ->label('Setujui terpilih')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->disabled(fn (): bool => ! self::settingsConfigured())
            ->tooltip(fn (): ?string => self::settingsConfigured()
                ? null
                : 'Atur gudang asal dan tujuan di menu Pengaturan Permintaan terlebih dahulu.')
            ->modalHeading('Setujui permintaan terpilih')
            ->modalDescription('Barang yang sama dari beberapa permintaan digabung menjadi satu baris per gudang asal, dengan jumlah yang dijumlahkan. Jumlah yang disetujui dibagikan berurutan ke tiap permintaan sesuai tanggal pengajuan, dan barang yang tidak dicentang akan ditolak.')
            ->modalSubmitActionLabel('Simpan keputusan')
            ->modalWidth(Width::SevenExtraLarge)
            ->fillForm(fn (Collection $records): array => [
                'lines' => self::bulkApprovalRowDefaults($records),
            ])
            ->schema(fn (): array => self::approvalSchema(withRequestColumn: true))
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): void {
                $decisions = [];

                foreach (collect($data['lines'] ?? [])->filter(fn (mixed $row): bool => is_array($row)) as $row) {
                    foreach (self::distributeApprovalRow($row) as $requestId => $requestDecisions) {
                        $decisions[$requestId] = [...($decisions[$requestId] ?? []), ...$requestDecisions];
                    }
                }

                $processed = 0;
                $failures = [];

                foreach ($records as $record) {
                    /** @var ItemRequest $record */
                    $rows = $decisions[(string) $record->getKey()] ?? [];

                    if ($rows === []) {
                        continue;
                    }

                    try {
                        app(ItemRequestService::class)->approve($record, [
                            'note' => $data['note'] ?? null,
                            'lines' => $rows,
                        ]);

                        $processed++;
                    } catch (ValidationException $exception) {
                        $failures[$record->code] = collect($exception->errors())->flatten()->first();
                    }
                }

                if ($processed > 0) {
                    Notification::make()
                        ->success()
                        ->title($processed.' permintaan diproses')
                        ->body('Keputusan persetujuan sudah disimpan dan stok barang yang disetujui sudah dipindahkan.')
                        ->send();
                }

                if ($failures !== []) {
                    Notification::make()
                        ->danger()
                        ->title('Sebagian permintaan gagal diproses')
                        ->body(collect($failures)
                            ->map(fn (string $message, int|string $code): string => $code.': '.$message)
                            ->implode("\n"))
                        ->persistent()
                        ->send();
                }
            });
    }

    /**
     * @return array<int, Section>
     */
    private static function approvalSchema(bool $withRequestColumn, ?ItemRequestSetting $settings = null): array
    {
        $settings ??= self::settingsFor(null);

        $warehouseState = $withRequestColumn
            ? 'Mengikuti pengaturan gudang tiap divisi'
            : null;

        $batchState = $withRequestColumn
            ? 'Mengikuti pengaturan batch tiap divisi'
            : ($settings?->productionBatch?->batch_code ?? 'Tanpa batch');

        return [
            Section::make('Tujuan pemindahan')
                ->columns(2)
                ->schema([
                    TextEntry::make('origin_warehouse')
                        ->label('Gudang asal')
                        ->state($warehouseState ?? $settings?->warehouse?->name ?? 'Belum diatur'),
                    TextEntry::make('destination_warehouse')
                        ->label('Gudang tujuan')
                        ->state($warehouseState ?? $settings?->destinationWarehouse?->name ?? 'Belum diatur'),
                    TextEntry::make('production_batch')
                        ->label('Batch produksi')
                        ->state($batchState)
                        ->columnSpanFull(),
                    Textarea::make('note')
                        ->label('Catatan')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
            Section::make('Keputusan per barang')
                ->description('Jumlah yang disetujui boleh melebihi jumlah yang diminta selama stok gudang asal mencukupi. Stok barang yang disetujui dipindahkan dari gudang asal ke gudang tujuan.')
                ->schema([
                    self::approvalRepeater($withRequestColumn)
                        ->columnSpanFull(),
                ]),
        ];
    }

    private static function approvalRepeater(bool $withRequestColumn): Repeater
    {
        $columns = $withRequestColumn
            ? [
                TableColumn::make('Permintaan')->width('12%'),
                TableColumn::make('Gudang asal')->width('12%'),
                TableColumn::make('Barang')->width('20%'),
                TableColumn::make('Diminta')->width('7%'),
                TableColumn::make('Stok asal')->width('9%'),
                TableColumn::make('Setujui')->width('6%'),
                TableColumn::make('Jumlah disetujui')->width('10%')->wrapHeader(),
                TableColumn::make('Alasan penolakan')->width('24%')->wrapHeader(),
            ]
            : [
                TableColumn::make('Barang')->width('28%'),
                TableColumn::make('Diminta')->width('9%'),
                TableColumn::make('Stok asal')->width('12%'),
                TableColumn::make('Setujui')->width('8%'),
                TableColumn::make('Jumlah disetujui')->width('12%')->wrapHeader(),
                TableColumn::make('Alasan penolakan')->width('31%')->wrapHeader(),
            ];

        $rowSchema = [];

        if ($withRequestColumn) {
            $rowSchema[] = Hidden::make('lines_json');
            $rowSchema[] = TextEntry::make('request_codes')
                ->hiddenLabel()
                ->wrap();
            $rowSchema[] = TextEntry::make('origin_display')
                ->hiddenLabel()
                ->wrap();
        } else {
            $rowSchema[] = Hidden::make('line_id');
        }

        $rowSchema[] = Hidden::make('requested_quantity');
        $rowSchema[] = TextEntry::make('item_label')
            ->hiddenLabel()
            ->wrap();
        $rowSchema[] = TextEntry::make('requested_display')
            ->hiddenLabel();
        $rowSchema[] = TextEntry::make('available_display')
            ->hiddenLabel()
            ->wrap();
        $rowSchema[] = Toggle::make('approved')
            ->hiddenLabel();
        $rowSchema[] = TextInput::make('quantity')
            ->hiddenLabel()
            ->numeric()
            ->minValue(0.001)
            ->required(fn (Get $get): bool => (bool) $get('approved'))
            ->disabled(fn (Get $get): bool => ! (bool) $get('approved'));
        $rowSchema[] = Textarea::make('rejection_note')
            ->hiddenLabel()
            ->rows(1)
            ->autosize()
            ->maxLength(255)
            ->required(fn (Get $get): bool => ! (bool) $get('approved'))
            ->disabled(fn (Get $get): bool => (bool) $get('approved'));

        return Repeater::make('lines')
            ->hiddenLabel()
            ->table($columns)
            ->schema($rowSchema)
            ->addable(false)
            ->deletable(false)
            ->reorderable(false);
    }

    private static function settingsFor(?int $divisionId): ?ItemRequestSetting
    {
        return ItemRequestSetting::resolveFor($divisionId)
            ?->loadMissing(['warehouse', 'destinationWarehouse', 'productionBatch']);
    }

    private static function settingsConfigured(): bool
    {
        return ItemRequestSetting::query()
            ->whereNull('division_id')
            ->whereNotNull('warehouse_id')
            ->whereNotNull('destination_warehouse_id')
            ->exists();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function approvalLineDefaults(ItemRequest $record): array
    {
        $record->loadMissing(['lines.item.baseUom']);

        $warehouseId = self::settingsFor($record->division_id)?->warehouse_id;

        $balances = blank($warehouseId)
            ? collect()
            : InventoryBalance::query()
                ->where('warehouse_id', $warehouseId)
                ->whereIn('item_id', $record->lines->pluck('item_id')->filter()->all())
                ->pluck('quantity_on_hand', 'item_id');

        return $record->lines
            ->sortBy('id')
            ->map(function (ItemRequestLine $line) use ($balances): array {
                $requested = (float) $line->quantity;
                $available = blank($line->item_id) ? null : (float) ($balances[$line->item_id] ?? 0);
                $canApprove = $available !== null && $available > 0;

                return [
                    'line_id' => $line->getKey(),
                    'item_label' => self::lineDisplayLabel($line),
                    'requested_quantity' => $requested,
                    'requested_display' => Number::format($requested, maxPrecision: 3, locale: app()->getLocale()),
                    'available_display' => $available === null
                        ? 'Belum dipetakan'
                        : Number::format($available, maxPrecision: 3, locale: app()->getLocale()),
                    'approved' => $canApprove,
                    'quantity' => $canApprove ? min($requested, $available) : $requested,
                    'rejection_note' => $canApprove
                        ? null
                        : ($available === null
                            ? 'Barang belum dipetakan.'
                            : 'Stok gudang asal tidak tersedia.'),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Barang yang sama dari beberapa permintaan digabung menjadi satu baris dengan
     * jumlah yang dijumlahkan, dipisah per gudang asal agar stok tiap divisi
     * dihitung dari gudangnya sendiri.
     *
     * @param  Collection<int, ItemRequest>  $records
     * @return array<int, array<string, mixed>>
     */
    private static function bulkApprovalRowDefaults(Collection $records): array
    {
        $requests = $records
            ->filter(fn (ItemRequest $record): bool => $record->isPending())
            ->sortBy(fn (ItemRequest $record): string => sprintf(
                '%s-%s',
                $record->created_at?->getTimestamp() ?? 0,
                $record->getKey(),
            ))
            ->values();

        if ($requests->isEmpty()) {
            return [];
        }

        $requests->each(fn (ItemRequest $record): ItemRequest => $record->loadMissing(['lines.item.baseUom']));

        $settings = ItemRequestSetting::query()->with('warehouse')->get();
        $defaultSettings = $settings->first(fn (ItemRequestSetting $setting): bool => $setting->division_id === null);

        $settingsFor = fn (?int $divisionId): ?ItemRequestSetting => $settings->first(
            fn (ItemRequestSetting $setting): bool => $setting->division_id !== null
                && (int) $setting->division_id === (int) $divisionId
                && $setting->isConfigured(),
        ) ?? $defaultSettings;

        $itemIds = $requests
            ->flatMap(fn (ItemRequest $record): array => $record->lines->pluck('item_id')->filter()->all())
            ->unique()
            ->values()
            ->all();

        $originIds = $requests
            ->map(fn (ItemRequest $record): mixed => $settingsFor($record->division_id)?->warehouse_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $balances = [];

        if ($originIds !== [] && $itemIds !== []) {
            InventoryBalance::query()
                ->whereIn('warehouse_id', $originIds)
                ->whereIn('item_id', $itemIds)
                ->get(['warehouse_id', 'item_id', 'quantity_on_hand'])
                ->each(function (InventoryBalance $balance) use (&$balances): void {
                    $balances[$balance->warehouse_id.'|'.$balance->item_id] = (float) $balance->quantity_on_hand;
                });
        }

        $groups = [];

        foreach ($requests as $request) {
            $origin = $settingsFor($request->division_id);
            $originId = $origin?->warehouse_id;

            foreach ($request->lines->sortBy('id') as $line) {
                $key = self::approvalGroupKey($line, $originId);

                $groups[$key] ??= [
                    'origin_id' => $originId,
                    'origin_display' => $origin?->warehouse?->name ?? 'Belum diatur',
                    'item_id' => $line->item_id,
                    'item_label' => self::lineDisplayLabel($line),
                    'request_codes' => [],
                    'requested_quantity' => 0.0,
                    'lines' => [],
                ];

                $groups[$key]['requested_quantity'] += (float) $line->quantity;
                $groups[$key]['request_codes'][$request->code] = $request->code;
                $groups[$key]['lines'][] = [
                    'request_id' => (string) $request->getKey(),
                    'line_id' => (string) $line->getKey(),
                    'quantity' => (float) $line->quantity,
                ];
            }
        }

        $rows = [];

        foreach ($groups as $group) {
            $requested = (float) $group['requested_quantity'];
            $available = blank($group['item_id'])
                ? null
                : (float) ($balances[$group['origin_id'].'|'.$group['item_id']] ?? 0);
            $canApprove = $available !== null && $available > 0;

            $rows[] = [
                'lines_json' => json_encode($group['lines']),
                'request_codes' => implode(', ', $group['request_codes']),
                'origin_display' => $group['origin_display'],
                'item_label' => $group['item_label'],
                'requested_quantity' => $requested,
                'requested_display' => Number::format($requested, maxPrecision: 3, locale: app()->getLocale()),
                'available_display' => $available === null
                    ? 'Belum dipetakan'
                    : Number::format($available, maxPrecision: 3, locale: app()->getLocale()),
                'approved' => $canApprove,
                'quantity' => $canApprove ? min($requested, $available) : $requested,
                'rejection_note' => $canApprove
                    ? null
                    : ($available === null
                        ? 'Barang belum dipetakan.'
                        : 'Stok gudang asal tidak tersedia.'),
            ];
        }

        return $rows;
    }

    private static function approvalGroupKey(ItemRequestLine $line, mixed $originWarehouseId = null): string
    {
        $origin = blank($originWarehouseId) ? 'tanpa-gudang' : (string) $originWarehouseId;

        if (filled($line->item_id)) {
            return $origin.'|item:'.$line->item_id;
        }

        return $origin.'|manual:'.mb_strtolower(trim((string) $line->requested_item_name));
    }

    /**
     * Jumlah yang disetujui pada satu baris gabungan dibagikan berurutan ke tiap
     * permintaan sesuai urutan baris saat baris dibentuk (tanggal pengajuan),
     * sehingga keputusan per permintaan tetap bisa disimpan.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, array<int, array<string, mixed>>>
     */
    private static function distributeApprovalRow(array $row): array
    {
        $lines = json_decode((string) ($row['lines_json'] ?? ''), true);

        if (! is_array($lines) || $lines === []) {
            return [];
        }

        $decisions = [];

        if (! (bool) ($row['approved'] ?? false)) {
            $note = trim((string) ($row['rejection_note'] ?? ''));

            foreach ($lines as $line) {
                $decisions[(string) ($line['request_id'] ?? '')][] = [
                    'line_id' => $line['line_id'] ?? null,
                    'approved' => false,
                    'rejection_note' => $note,
                ];
            }

            return $decisions;
        }

        $remaining = (float) ($row['quantity'] ?? 0);
        $lastIndex = count($lines) - 1;

        foreach ($lines as $index => $line) {
            $requested = (float) ($line['quantity'] ?? 0);

            // Sisa jumlah yang melebihi total permintaan dibebankan ke baris terakhir
            // agar persetujuan berlebih tetap ikut dipindahkan stoknya.
            $granted = $index === $lastIndex
                ? round(max($remaining, 0.0), 3)
                : round(min($requested, max($remaining, 0.0)), 3);

            $remaining = round($remaining - $granted, 3);

            $decisions[(string) ($line['request_id'] ?? '')][] = $granted > 0
                ? [
                    'line_id' => $line['line_id'] ?? null,
                    'approved' => true,
                    'quantity' => $granted,
                ]
                : [
                    'line_id' => $line['line_id'] ?? null,
                    'approved' => false,
                    'rejection_note' => 'Jumlah yang disetujui habis untuk barang ini.',
                ];
        }

        return $decisions;
    }

    private static function lineDisplayLabel(ItemRequestLine $line): string
    {
        return filled($line->item)
            ? $line->item->item_code.' — '.$line->item->item_name
            : ($line->requested_item_name ?? '—');
    }

    private static function whereCreatedBetween(Builder $query, ?string $from, ?string $until): Builder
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

    private static function applyRequestPeriod(Builder $query, ?string $period): Builder
    {
        [$from, $until] = match ($period) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            'last_7_days' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'last_30_days' => [now()->subDays(29)->startOfDay(), now()->endOfDay()],
            'this_month' => [now()->startOfMonth(), now()->endOfMonth()],
            default => [null, null],
        };

        return self::whereCreatedBetween(
            $query,
            $from?->toDateString(),
            $until?->toDateString(),
        );
    }

    /**
     * @param  array<int, string>  $statePaths
     */
    private static function refreshAfterAction(ItemRequest $record, Component $livewire, array $statePaths): void
    {
        $record->refresh();

        if (method_exists($livewire, 'refreshFormData')) {
            $livewire->refreshFormData($statePaths);
        }
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItemRequests::route('/'),
            'edit' => EditItemRequest::route('/{record}/edit'),
        ];
    }
}
