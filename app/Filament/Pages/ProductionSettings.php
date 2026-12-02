<?php

namespace App\Filament\Pages;

use App\Models\Division;
use App\Models\ProductionBatch;
use App\Models\ProductionSetting;
use App\Models\Warehouse;
use BackedEnum;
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

class ProductionSettings extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?string $navigationLabel = 'Pengaturan Produksi';

    protected static ?string $title = 'Pengaturan Produksi';

    protected static ?string $slug = 'pengaturan-produksi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.pages.production-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function getSubheading(): ?string
    {
        $subheading = 'Gudang material, gudang hasil, dan batch produksi per divisi. Nilai ini dipakai otomatis saat mencatat hasil produksi.';

        $missing = $this->divisionsWithoutOverride();

        if ($missing !== []) {
            return $subheading.' Belum punya pengaturan khusus: '.implode(', ', $missing).'.';
        }

        return $subheading;
    }

    public function mount(): void
    {
        $settings = ProductionSetting::current();

        $overrides = ProductionSetting::query()
            ->whereNotNull('division_id')
            ->get()
            ->keyBy('division_id');

        $this->form->fill([
            'material_warehouse_id' => $settings->material_warehouse_id,
            'output_warehouse_id' => $settings->output_warehouse_id,
            'production_batch_id' => $settings->production_batch_id,
            'division_rows' => Division::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Division $division): array => [
                    'division_id' => (string) $division->getKey(),
                    'division_name' => $division->name,
                    'material_warehouse_id' => $overrides->get($division->getKey())?->material_warehouse_id,
                    'output_warehouse_id' => $overrides->get($division->getKey())?->output_warehouse_id,
                    'production_batch_id' => $overrides->get($division->getKey())?->production_batch_id,
                ])
                ->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Gudang default produksi')
                    ->description('Dipakai bila divisi barang hasil belum punya pengaturan khusus, atau untuk melengkapi kolom gudang yang belum diisi per divisi.')
                    ->columns(2)
                    ->schema([
                        Select::make('material_warehouse_id')
                            ->label('Gudang material')
                            ->options(fn (): array => $this->warehouseOptions())
                            ->required()
                            ->searchable()
                            ->helperText('Stok material sesuai komposisi dikurangi dari gudang ini.'),
                        Select::make('output_warehouse_id')
                            ->label('Gudang hasil produksi')
                            ->options(fn (): array => $this->warehouseOptions())
                            ->required()
                            ->searchable()
                            ->helperText('Barang hasil produksi masuk ke gudang ini. Boleh sama dengan gudang material.'),
                        Select::make('production_batch_id')
                            ->label('Batch default')
                            ->options(fn (Get $get): array => ProductionBatch::selectableOptions($get('production_batch_id')))
                            ->placeholder('Tanpa batch')
                            ->searchable()
                            ->helperText('Dipakai otomatis saat mencatat hasil produksi; hasil dan pemakaian material tercatat pada batch ini.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Pengaturan khusus divisi')
                    ->description('Isi gudang yang berbeda dari default untuk divisi terkait. Cukup isi salah satu kolom bila hanya ingin mengganti gudang hasil atau gudang material saja; kosongkan semuanya untuk mengikuti default.')
                    ->schema([
                        Repeater::make('division_rows')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Divisi')->width('18%'),
                                TableColumn::make('Gudang material')->width('27%'),
                                TableColumn::make('Gudang hasil produksi')->width('27%'),
                                TableColumn::make('Batch default')->width('28%'),
                            ])
                            ->schema([
                                Hidden::make('division_id'),
                                TextEntry::make('division_name')
                                    ->hiddenLabel()
                                    ->wrap(),
                                Select::make('material_warehouse_id')
                                    ->hiddenLabel()
                                    ->placeholder('Ikuti default')
                                    ->options(fn (): array => $this->warehouseOptions())
                                    ->searchable(),
                                Select::make('output_warehouse_id')
                                    ->hiddenLabel()
                                    ->placeholder('Ikuti default')
                                    ->options(fn (): array => $this->warehouseOptions())
                                    ->searchable(),
                                Select::make('production_batch_id')
                                    ->hiddenLabel()
                                    ->placeholder('Tanpa batch')
                                    ->options(fn (Get $get): array => ProductionBatch::selectableOptions($get('production_batch_id')))
                                    ->searchable(),
                            ])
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
            ProductionSetting::current()->update([
                'material_warehouse_id' => $data['material_warehouse_id'] ?? null,
                'output_warehouse_id' => $data['output_warehouse_id'] ?? null,
                'production_batch_id' => $data['production_batch_id'] ?? null,
            ]);

            $rows = collect($data['division_rows'] ?? [])
                ->filter(fn (mixed $row): bool => is_array($row));

            foreach ($rows as $row) {
                $divisionId = $row['division_id'] ?? null;

                if (blank($divisionId)) {
                    continue;
                }

                $material = $row['material_warehouse_id'] ?? null;
                $output = $row['output_warehouse_id'] ?? null;
                $batch = $row['production_batch_id'] ?? null;

                if (blank($material) && blank($output) && blank($batch)) {
                    ProductionSetting::query()
                        ->where('division_id', $divisionId)
                        ->delete();

                    continue;
                }

                ProductionSetting::query()->updateOrCreate(
                    ['division_id' => $divisionId],
                    [
                        'material_warehouse_id' => $material,
                        'output_warehouse_id' => $output,
                        'production_batch_id' => $batch,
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
     * Divisi aktif yang punya barang stok tetapi belum punya pengaturan khusus.
     *
     * @return array<int, string>
     */
    public function divisionsWithoutOverride(): array
    {
        $configured = ProductionSetting::query()
            ->whereNotNull('division_id')
            ->pluck('division_id')
            ->all();

        return Division::query()
            ->where('is_active', true)
            ->whereNotIn('id', $configured)
            ->whereHas('items', fn ($query) => $query->where('is_stockable', true))
            ->orderBy('name')
            ->pluck('name')
            ->all();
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
