<?php

namespace App\Services;

use App\Models\Division;
use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemComponent;
use App\Models\ProductionBatch;
use App\Models\ProductionSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class ProductionOutputService
{
    public function __construct(
        private StockMovementService $movements,
    ) {}

    /**
     * Barang yang bisa dicatat sebagai hasil produksi: punya komposisi aktif.
     * Termasuk semi material yang komposisinya diurai dari bahan baku.
     */
    public function itemsWithCompositionQuery(): Builder
    {
        return Item::query()
            ->where('is_stockable', true)
            ->where('has_variants', false)
            ->whereHas('components', fn (Builder $query): Builder => $query->where('is_active', true));
    }

    /**
     * Nilai efektif pengaturan produksi untuk sebuah divisi. Kolom yang masih
     * kosong pada baris divisi diisi dari pengaturan default.
     *
     * @return array{
     *     material_warehouse_id: int|null,
     *     material_warehouse_name: string|null,
     *     output_warehouse_id: int|null,
     *     output_warehouse_name: string|null,
     *     production_batch_id: string|null,
     *     production_batch_code: string|null,
     * }
     */
    public function effectiveSetting(?int $divisionId): array
    {
        $relations = ['materialWarehouse:id,name', 'outputWarehouse:id,name', 'productionBatch:id,batch_code'];

        $default = ProductionSetting::query()
            ->with($relations)
            ->whereNull('division_id')
            ->first();

        $override = filled($divisionId)
            ? ProductionSetting::query()
                ->with($relations)
                ->where('division_id', $divisionId)
                ->first()
            : null;

        $material = $override?->materialWarehouse ?? $default?->materialWarehouse;
        $output = $override?->outputWarehouse ?? $default?->outputWarehouse;
        $batch = $override?->productionBatch ?? $default?->productionBatch;

        return [
            'material_warehouse_id' => $material !== null ? (int) $material->getKey() : null,
            'material_warehouse_name' => $material?->name,
            'output_warehouse_id' => $output !== null ? (int) $output->getKey() : null,
            'output_warehouse_name' => $output?->name,
            'production_batch_id' => $batch !== null ? (string) $batch->getKey() : null,
            'production_batch_code' => $batch?->batch_code,
        ];
    }

    /**
     * Material yang akan dipotong untuk sejumlah hasil produksi, beserta stok
     * pada gudang material terpilih. Hanya untuk tampilan.
     *
     * @return array<int, array{code: string, name: string, required: float, on_hand: float, shortage: float}>
     */
    public function materialPreview(Item $item, float $quantity, ?int $materialWarehouseId): array
    {
        if ($quantity <= 0) {
            return [];
        }

        $item->loadMissing('components.componentItem');

        $components = $item->components
            ->where('is_active', true)
            ->filter(fn (ItemComponent $component): bool => $component->componentItem !== null
                && (float) $component->quantity * $quantity > 0)
            ->values();

        if ($components->isEmpty()) {
            return [];
        }

        $balances = $materialWarehouseId === null
            ? collect()
            : InventoryBalance::query()
                ->whereIn('item_id', $components->pluck('component_item_id')->unique()->all())
                ->where('warehouse_id', $materialWarehouseId)
                ->pluck('quantity_on_hand', 'item_id');

        return $components
            ->map(function (ItemComponent $component) use ($quantity, $balances): array {
                $required = round((float) $component->quantity * $quantity, 3);
                $onHand = (float) ($balances->get($component->component_item_id) ?? 0);

                return [
                    'code' => $component->componentItem?->item_code ?? '—',
                    'name' => $component->componentItem?->item_name ?? '—',
                    'required' => $required,
                    'on_hand' => $onHand,
                    'shortage' => max(round($required - $onHand, 3), 0.0),
                ];
            })
            ->all();
    }

    /**
     * Catat satu hasil produksi memakai gudang material, gudang hasil, dan
     * batch dari pengaturan produksi divisi terkait. Bila `$consumeMaterials`
     * dimatikan, hanya barang hasil yang masuk tanpa memotong material.
     *
     * @throws ValidationException
     */
    public function record(
        ?int $divisionId,
        string $itemId,
        float $quantity,
        ?string $occurredAt = null,
        ?string $note = null,
        bool $consumeMaterials = true,
    ): InventoryMovement {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah hasil produksi harus lebih dari 0.',
            ]);
        }

        $item = Item::query()->with('components.componentItem')->find($itemId);

        if (! $item) {
            throw ValidationException::withMessages([
                'item_id' => 'Barang hasil produksi tidak ditemukan.',
            ]);
        }

        if (! $this->hasActiveComponents($item)) {
            throw ValidationException::withMessages([
                'item_id' => 'Barang ini belum memiliki komposisi aktif. Lengkapi di menu Komposisi Barang.',
            ]);
        }

        $divisionName = filled($divisionId)
            ? Division::query()->whereKey($divisionId)->value('name')
            : null;

        $divisionName = filled($divisionName) ? (string) $divisionName : 'tanpa divisi';

        $setting = $this->effectiveSetting($divisionId);

        if ($setting['output_warehouse_id'] === null) {
            throw ValidationException::withMessages([
                'division_id' => "Gudang hasil produksi untuk divisi {$divisionName} belum diatur di Pengaturan Produksi.",
            ]);
        }

        if ($consumeMaterials && $setting['material_warehouse_id'] === null) {
            throw ValidationException::withMessages([
                'division_id' => "Gudang material untuk divisi {$divisionName} belum diatur di Pengaturan Produksi.",
            ]);
        }

        if ($setting['production_batch_id'] === null) {
            throw ValidationException::withMessages([
                'division_id' => "Batch produksi untuk divisi {$divisionName} belum diatur di Pengaturan Produksi.",
            ]);
        }

        $batchId = ProductionBatch::validateSelectable($setting['production_batch_id'], 'division_id');
        $batch = ProductionBatch::query()->find($batchId);

        return $this->movements->recordProductionOutput([
            'type' => InventoryMovement::TYPE_IN_PRODUCTION,
            'item_id' => $item->getKey(),
            'warehouse_id' => $setting['output_warehouse_id'],
            'division_id' => $divisionId,
            'material_warehouse_id' => $setting['material_warehouse_id'],
            'quantity' => $quantity,
            'production_batch_id' => $batchId,
            'consume_components' => $consumeMaterials,
            'occurred_at' => filled($occurredAt) ? $occurredAt : now(),
            'reference' => 'PRODUKSI-'.$batch?->batch_code,
            'note' => filled($note)
                ? $note
                : "Hasil produksi divisi {$divisionName} (batch {$batch?->batch_code})"
                    .($consumeMaterials ? '' : ' tanpa potong material'),
        ]);
    }

    private function hasActiveComponents(Item $item): bool
    {
        return $item->components
            ->where('is_active', true)
            ->contains(fn (ItemComponent $component): bool => $component->componentItem !== null);
    }
}
