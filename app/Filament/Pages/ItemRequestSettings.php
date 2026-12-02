<?php

namespace App\Filament\Pages;

use App\Models\Division;
use App\Models\ItemRequestSetting;
use App\Models\ProductionBatch;
use App\Models\Warehouse;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class ItemRequestSettings extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Permintaan Barang';

    protected static ?string $navigationLabel = 'Pengaturan Permintaan';

    protected static ?string $title = 'Pengaturan Permintaan Barang';

    protected static ?string $slug = 'pengaturan-permintaan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.item-request-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $settings = ItemRequestSetting::current();

        $overrides = ItemRequestSetting::query()
            ->whereNotNull('division_id')
            ->get()
            ->keyBy('division_id');

        $this->form->fill([
            'warehouse_id' => $settings->warehouse_id,
            'destination_warehouse_id' => $settings->destination_warehouse_id,
            'production_batch_id' => $settings->production_batch_id,
            'division_warehouses' => Division::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Division $division): array => [
                    'division_id' => (string) $division->getKey(),
                    'division_name' => $division->name,
                    'warehouse_id' => $overrides->get($division->getKey())?->warehouse_id,
                    'destination_warehouse_id' => $overrides->get($division->getKey())?->destination_warehouse_id,
                    'production_batch_id' => $overrides->get($division->getKey())?->production_batch_id,
                ])
                ->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Gudang default untuk approval')
                    ->description('Dipakai saat permintaan disetujui bila divisi pemohon belum punya gudang khusus. Stok otomatis dipindahkan dari gudang asal ke gudang tujuan ini tanpa memilih ulang setiap approval.')
                    ->columns(2)
                    ->schema([
                        Select::make('warehouse_id')
                            ->label('Gudang asal')
                            ->options(fn (): array => $this->warehouseOptions())
                            ->required()
                            ->searchable()
                            ->helperText('Stok barang yang diminta akan dikurangi dari gudang ini.'),
                        Select::make('destination_warehouse_id')
                            ->label('Gudang tujuan')
                            ->options(fn (): array => $this->warehouseOptions())
                            ->required()
                            ->searchable()
                            ->different('warehouse_id')
                            ->validationMessages([
                                'different' => 'Gudang tujuan harus berbeda dari gudang asal.',
                            ])
                            ->helperText('Stok akan ditambahkan ke gudang ini.'),
                        Select::make('production_batch_id')
                            ->label('Batch produksi')
                            ->options(fn (Get $get): array => ProductionBatch::selectableOptions($get('production_batch_id')))
                            ->placeholder('Tanpa batch')
                            ->searchable()
                            ->helperText('Transaksi pindah gudang dari approval akan mencantumkan kode batch ini. Kosongkan bila tidak perlu.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Gudang khusus divisi')
                    ->description('Gudang ini menggantikan gudang default ketika permintaan berasal dari divisi terkait. Kosongkan kedua pilihan gudang untuk memakai gudang default; batch produksi berlaku per baris divisi.')
                    ->schema([
                        Repeater::make('division_warehouses')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Divisi')->width('18%'),
                                TableColumn::make('Gudang asal')->width('27%'),
                                TableColumn::make('Gudang tujuan')->width('27%'),
                                TableColumn::make('Batch produksi')->width('28%'),
                            ])
                            ->schema([
                                Hidden::make('division_id'),
                                TextEntry::make('division_name')
                                    ->hiddenLabel()
                                    ->wrap(),
                                Select::make('warehouse_id')
                                    ->hiddenLabel()
                                    ->placeholder('Ikuti default')
                                    ->options(fn (): array => $this->warehouseOptions())
                                    ->searchable()
                                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                        $destination = $get('destination_warehouse_id');

                                        if (blank($value) && filled($destination)) {
                                            $fail('Isi gudang asal dan tujuan sekaligus, atau kosongkan keduanya.');
                                        }

                                        if (filled($value) && (string) $value === (string) $destination) {
                                            $fail('Gudang tujuan harus berbeda dari gudang asal.');
                                        }
                                    }),
                                Select::make('destination_warehouse_id')
                                    ->hiddenLabel()
                                    ->placeholder('Ikuti default')
                                    ->options(fn (): array => $this->warehouseOptions())
                                    ->searchable()
                                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                        $origin = $get('warehouse_id');

                                        if (blank($value) && filled($origin)) {
                                            $fail('Isi gudang asal dan tujuan sekaligus, atau kosongkan keduanya.');
                                        }

                                        if (filled($value) && (string) $value === (string) $origin) {
                                            $fail('Gudang tujuan harus berbeda dari gudang asal.');
                                        }
                                    }),
                                Select::make('production_batch_id')
                                    ->hiddenLabel()
                                    ->placeholder('Tanpa batch')
                                    ->options(fn (Get $get): array => ProductionBatch::selectableOptions($get('production_batch_id')))
                                    ->searchable(),
                            ])
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                foreach (is_array($value) ? $value : [] as $row) {
                                    if (! is_array($row)) {
                                        continue;
                                    }

                                    $origin = $row['warehouse_id'] ?? null;
                                    $destination = $row['destination_warehouse_id'] ?? null;

                                    if (blank($origin) && blank($destination)) {
                                        continue;
                                    }

                                    if (blank($origin) || blank($destination)) {
                                        $fail('Isi gudang asal dan tujuan sekaligus, atau kosongkan keduanya.');

                                        return;
                                    }

                                    if ((string) $origin === (string) $destination) {
                                        $fail('Gudang tujuan harus berbeda dari gudang asal.');

                                        return;
                                    }
                                }
                            })
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        DB::transaction(function () use ($data): void {
            ItemRequestSetting::current()->update([
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'destination_warehouse_id' => $data['destination_warehouse_id'] ?? null,
                'production_batch_id' => $data['production_batch_id'] ?? null,
            ]);

            $rows = collect($data['division_warehouses'] ?? [])
                ->filter(fn (mixed $row): bool => is_array($row));

            foreach ($rows as $row) {
                $divisionId = $row['division_id'] ?? null;

                if (blank($divisionId)) {
                    continue;
                }

                $origin = $row['warehouse_id'] ?? null;
                $destination = $row['destination_warehouse_id'] ?? null;

                if (blank($origin) || blank($destination)) {
                    ItemRequestSetting::query()
                        ->where('division_id', $divisionId)
                        ->delete();

                    continue;
                }

                ItemRequestSetting::query()->updateOrCreate(
                    ['division_id' => $divisionId],
                    [
                        'warehouse_id' => $origin,
                        'destination_warehouse_id' => $destination,
                        'production_batch_id' => $row['production_batch_id'] ?? null,
                    ],
                );
            }
        });

        Notification::make()
            ->success()
            ->title('Pengaturan disimpan')
            ->body('Gudang default dan gudang khusus divisi sudah diperbarui.')
            ->send();
    }

    /**
     * @return array<int, string>
     */
    private function warehouseOptions(): array
    {
        return Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
