<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\InfiniteSelect;
use App\Filament\Resources\ProductionBatches\ProductionBatchResource;
use App\Models\Division;
use App\Models\Item;
use App\Services\ProductionOutputService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class ProductionOutput extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?string $navigationLabel = 'Hasil Produksi';

    protected static ?string $title = 'Catat Hasil Produksi';

    protected static ?string $slug = 'hasil-produksi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.pages.production-output';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function getSubheading(): ?string
    {
        return 'Pilih divisi, lalu barang yang memiliki komposisi dan jumlah hasilnya. Gudang material, gudang hasil, dan batch diambil dari Pengaturan Produksi. Material bisa dipotong otomatis atau dilewati.';
    }

    public function mount(): void
    {
        $this->form->fill([
            'division_id' => null,
            'item_id' => null,
            'quantity' => null,
            'consume_materials' => true,
            'occurred_at' => now(),
            'note' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Hasil produksi')
                    ->columns(2)
                    ->schema([
                        Select::make('division_id')
                            ->label('Divisi')
                            ->options(fn (): array => Division::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->required()
                            ->live()
                            ->helperText('Menentukan gudang material, gudang hasil, dan batch dari Pengaturan Produksi.'),
                        InfiniteSelect::make('item_id')
                            ->label('Barang')
                            ->required()
                            ->live()
                            ->getPaginatedOptionsUsing(function (int $offset, int $limit, ?string $search): array {
                                $query = app(ProductionOutputService::class)
                                    ->itemsWithCompositionQuery()
                                    ->when(filled($search), fn (Builder $query): Builder => $query->where(
                                        fn (Builder $query): Builder => $query
                                            ->where('item_code', 'like', "%{$search}%")
                                            ->orWhere('item_name', 'like', "%{$search}%"),
                                    ));

                                $rows = $query->orderBy('item_name')->skip($offset)->take($limit + 1)->get();

                                return [
                                    'options' => $rows->take($limit)
                                        ->mapWithKeys(fn (Item $item): array => [
                                            $item->getKey() => "{$item->item_code} — {$item->item_name}",
                                        ])
                                        ->all(),
                                    'hasMore' => $rows->count() > $limit,
                                ];
                            })
                            ->getOptionLabelUsing(function ($value): ?string {
                                $item = Item::query()->find($value);

                                return $item ? "{$item->item_code} — {$item->item_name}" : null;
                            })
                            ->helperText('Hanya barang yang memiliki komposisi aktif, termasuk semi material.'),
                        TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(0.001)
                            ->required()
                            ->live(onBlur: true),
                        Toggle::make('consume_materials')
                            ->label('Potong material sesuai komposisi')
                            ->helperText('Aktif: material aktif pada komposisi barang otomatis dikurangi dari gudang material. Nonaktif: hanya barang hasil yang masuk ke gudang hasil.')
                            ->default(true)
                            ->live()
                            ->columnSpanFull(),
                        DateTimePicker::make('occurred_at')
                            ->label('Tanggal & waktu')
                            ->default(now())
                            ->required(),
                        TextEntry::make('setting_summary')
                            ->label('Gudang & batch produksi')
                            ->html()
                            ->columnSpanFull()
                            ->state(fn (Get $get): HtmlString => $this->settingSummaryHtml($get)),
                        TextEntry::make('material_preview')
                            ->label('Material yang akan dipotong')
                            ->html()
                            ->columnSpanFull()
                            ->state(fn (Get $get): HtmlString => $this->materialPreviewHtml($get)),
                    ]),
                Section::make('Keterangan')
                    ->collapsible()
                    ->schema([
                        Textarea::make('note')
                            ->label('Catatan')
                            ->rows(3),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        try {
            $movement = app(ProductionOutputService::class)->record(
                filled($data['division_id'] ?? null) ? (int) $data['division_id'] : null,
                (string) ($data['item_id'] ?? ''),
                (float) ($data['quantity'] ?? 0),
                filled($data['occurred_at'] ?? null) ? (string) $data['occurred_at'] : null,
                $data['note'] ?? null,
                (bool) ($data['consume_materials'] ?? true),
            );
        } catch (ValidationException $exception) {
            throw $this->prefixFormErrors($exception);
        }

        Notification::make()
            ->success()
            ->title('Hasil produksi tercatat')
            ->body(($movement->item?->item_code ?? 'Barang').' sebanyak '
                .Number::format((float) $movement->quantity, maxPrecision: 3, locale: app()->getLocale())
                .' masuk ke '.($movement->warehouse?->name ?? 'gudang hasil produksi').'.')
            ->send();

        $this->form->fill([
            'division_id' => $data['division_id'] ?? null,
            'item_id' => null,
            'quantity' => null,
            'consume_materials' => (bool) ($data['consume_materials'] ?? true),
            'occurred_at' => now(),
            'note' => null,
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewBatch')
                ->label('Lihat batch')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->visible(fn (): bool => $this->resolvedBatchId() !== null)
                ->url(fn (): string => ProductionBatchResource::getUrl('view', [
                    'record' => $this->resolvedBatchId(),
                ])),
            Action::make('settings')
                ->label('Pengaturan produksi')
                ->icon('heroicon-o-adjustments-horizontal')
                ->color('gray')
                ->url(fn (): string => ProductionSettings::getUrl()),
            Action::make('publicForm')
                ->label('Buka form publik')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->openUrlInNewTab()
                ->url(fn (): string => route('production-output.create')),
        ];
    }

    private function settingSummaryHtml(Get $get): HtmlString
    {
        $divisionId = filled($get('division_id')) ? (int) $get('division_id') : null;

        if ($divisionId === null) {
            return new HtmlString('Pilih divisi untuk memuat gudang material, gudang hasil, dan batch dari Pengaturan Produksi.');
        }

        $setting = app(ProductionOutputService::class)->effectiveSetting($divisionId);
        $consumeMaterials = (bool) $get('consume_materials');

        $summary = 'Gudang hasil: <strong>'.e($setting['output_warehouse_name'] ?? '—').'</strong>'
            .' · Batch: <strong>'.e($setting['production_batch_code'] ?? '—').'</strong>'
            .($consumeMaterials
                ? ' · Gudang material: <strong>'.e($setting['material_warehouse_name'] ?? '—').'</strong>'
                : ' · <span style="color:#b45309;font-weight:600">material tidak dipotong</span>');

        $missing = [];

        if ($consumeMaterials && $setting['material_warehouse_id'] === null) {
            $missing[] = 'gudang material';
        }

        if ($setting['output_warehouse_id'] === null) {
            $missing[] = 'gudang hasil';
        }

        if ($setting['production_batch_id'] === null) {
            $missing[] = 'batch';
        }

        if ($missing !== []) {
            $summary .= '<div style="color:#dc2626;font-weight:600">Belum diatur: '.e(implode(', ', $missing))
                .'. Lengkapi di Pengaturan Produksi.</div>';
        }

        return new HtmlString('<div style="font-size:0.875rem">'.$summary.'</div>');
    }

    private function materialPreviewHtml(Get $get): HtmlString
    {
        if (! (bool) $get('consume_materials')) {
            return new HtmlString('Material tidak dipotong pada pencatatan ini; hanya barang hasil produksi yang masuk ke gudang hasil.');
        }

        if (blank($get('item_id'))) {
            return new HtmlString('Pilih barang untuk melihat material yang akan dipotong.');
        }

        $quantity = (float) $get('quantity');

        if ($quantity <= 0) {
            return new HtmlString('Isi jumlah hasil produksi untuk melihat kebutuhan material.');
        }

        $item = Item::query()->with('components.componentItem')->find($get('item_id'));

        if (! $item) {
            return new HtmlString('Barang tidak ditemukan.');
        }

        $setting = app(ProductionOutputService::class)->effectiveSetting(
            filled($get('division_id')) ? (int) $get('division_id') : null,
        );

        if ($setting['material_warehouse_id'] === null) {
            return new HtmlString('Gudang material belum diatur. Lengkapi di Pengaturan Produksi.');
        }

        $rows = app(ProductionOutputService::class)->materialPreview(
            $item,
            $quantity,
            $setting['material_warehouse_id'],
        );

        if ($rows === []) {
            return new HtmlString('Barang ini belum memiliki komposisi aktif, sehingga tidak ada material yang dipotong.');
        }

        $lines = collect($rows)
            ->map(function (array $row): string {
                $required = Number::format((float) $row['required'], maxPrecision: 3, locale: app()->getLocale());
                $onHand = Number::format((float) $row['on_hand'], maxPrecision: 3, locale: app()->getLocale());

                $status = (float) $row['shortage'] > 0
                    ? ' · <span style="color:#dc2626;font-weight:600">kurang '.Number::format((float) $row['shortage'], maxPrecision: 3, locale: app()->getLocale()).'</span>'
                    : ' · <span style="color:#16a34a">cukup</span>';

                return '<li style="margin-bottom:0.25rem">'
                    .e("{$row['code']} — {$row['name']}")
                    .': butuh <strong>'.$required.'</strong>'
                    .' · stok '.$onHand
                    .$status
                    .'</li>';
            })
            ->implode('');

        return new HtmlString(
            '<div style="font-size:0.875rem">Gudang material: <strong>'.e($setting['material_warehouse_name'] ?? '—').'</strong>'
            .'<ul style="margin-top:0.5rem;list-style:disc;padding-left:1.25rem">'.$lines.'</ul></div>'
        );
    }

    private function resolvedBatchId(): ?string
    {
        $divisionId = filled($this->data['division_id'] ?? null) ? (int) $this->data['division_id'] : null;

        if ($divisionId === null) {
            return null;
        }

        return app(ProductionOutputService::class)->effectiveSetting($divisionId)['production_batch_id'];
    }

    private function prefixFormErrors(ValidationException $exception): ValidationException
    {
        $prefix = $this->form->getStatePath();

        if (blank($prefix)) {
            return $exception;
        }

        $errors = collect($exception->errors())
            ->mapWithKeys(fn (array $messages, string $key): array => [
                str_starts_with($key, "{$prefix}.") ? $key : "{$prefix}.{$key}" => $messages,
            ])
            ->all();

        return ValidationException::withMessages($errors);
    }
}
