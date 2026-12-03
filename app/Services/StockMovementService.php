<?php

namespace App\Services;

use App\Models\InventoryBalance;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemComponent;
use App\Models\ProductionBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    /**
     * Catat satu transaksi stok dan perbarui saldo gudang.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes): InventoryMovement
    {
        $quantity = (float) ($attributes['quantity'] ?? 0);

        $this->ensurePositiveQuantity($quantity);

        return DB::transaction(function () use ($attributes, $quantity): InventoryMovement {
            $data = Arr::only($attributes, [
                'type',
                'item_id',
                'warehouse_id',
                'division_id',
                'production_batch_id',
                'stock_opname_id',
                'item_request_id',
                'delivery_id',
                'vendor_id',
                'transfer_group_id',
                'parent_movement_id',
                'occurred_at',
                'reference',
                'note',
                'created_by',
            ]);

            $movement = InventoryMovement::create([
                ...$data,
                'quantity' => $quantity,
                'occurred_at' => $data['occurred_at'] ?? now(),
                'created_by' => $data['created_by'] ?? Auth::id(),
            ]);

            $delta = InventoryMovement::isOutgoingType($movement->type)
                ? -$quantity
                : $quantity;

            $this->applyDelta($movement->item_id, $movement->warehouse_id, $delta);

            return $movement;
        });
    }

    /**
     * Catat beberapa barang sekaligus dalam satu transaksi dengan atribut bersama.
     * Barang yang sama pada lebih dari satu baris digabung jumlahnya.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<int, InventoryMovement>
     */
    public function recordMany(array $attributes): array
    {
        $type = (string) ($attributes['type'] ?? '');

        if ($type === '' || in_array($type, [InventoryMovement::TYPE_TRANSFER, InventoryMovement::TYPE_OUT_DELIVERY], true)) {
            throw ValidationException::withMessages([
                'items' => 'Jenis transaksi ini tidak dapat dicatat sebagai beberapa barang sekaligus.',
            ]);
        }

        $quantities = $this->aggregateItemQuantities($attributes['items'] ?? []);

        if ($quantities === []) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu barang dengan jumlah lebih dari 0.',
            ]);
        }

        $shared = Arr::only($attributes, [
            'type',
            'warehouse_id',
            'division_id',
            'production_batch_id',
            'vendor_id',
            'occurred_at',
            'reference',
            'note',
            'created_by',
        ]);

        $consumeComponents = $type === InventoryMovement::TYPE_IN_PRODUCTION
            && (bool) ($attributes['consume_components'] ?? true)
            && filled($shared['production_batch_id'] ?? null);

        if (InventoryMovement::isOutgoingType($type)) {
            $this->ensureSufficientStock($quantities, $shared['warehouse_id'] ?? null);
        }

        return DB::transaction(function () use ($quantities, $shared, $consumeComponents): array {
            $movements = [];

            foreach ($quantities as $itemId => $quantity) {
                $payload = [
                    ...$shared,
                    'item_id' => $itemId,
                    'quantity' => $quantity,
                ];

                $movements[] = $consumeComponents
                    ? $this->recordProductionOutput($payload)
                    : $this->record($payload);
            }

            return $movements;
        });
    }

    /**
     * Gabungkan baris barang duplikat menjadi satu jumlah per barang.
     *
     * @return array<string, float>
     */
    private function aggregateItemQuantities(mixed $rows): array
    {
        $quantities = [];

        foreach ((array) $rows as $row) {
            $itemId = (string) ($row['item_id'] ?? '');
            $quantity = (float) ($row['quantity'] ?? 0);

            if (blank($itemId) && $quantity <= 0) {
                continue;
            }

            if (blank($itemId) || $quantity <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'Setiap baris barang harus memiliki barang dan jumlah lebih dari 0.',
                ]);
            }

            $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $quantity;
        }

        return $quantities;
    }

    /**
     * Pastikan stok gudang mencukupi untuk seluruh barang sebelum dicatat.
     *
     * @param  array<string, float>  $quantities
     */
    private function ensureSufficientStock(array $quantities, int|string|null $warehouseId): void
    {
        if (blank($warehouseId)) {
            return;
        }

        $itemCodes = Item::query()
            ->whereIn('id', array_keys($quantities))
            ->pluck('item_code', 'id');

        $shortages = [];

        foreach ($quantities as $itemId => $quantity) {
            $onHand = $this->onHand($itemId, $warehouseId);

            if ($onHand < $quantity) {
                $shortages[] = ($itemCodes[$itemId] ?? $itemId)
                    .' butuh '.Number::format($quantity, maxPrecision: 3, locale: app()->getLocale())
                    .', tersedia '.Number::format($onHand, maxPrecision: 3, locale: app()->getLocale());
            }
        }

        if ($shortages !== []) {
            throw ValidationException::withMessages([
                'items' => 'Stok tidak mencukupi — '.implode('; ', $shortages).'.',
            ]);
        }
    }

    /**
     * Catat hasil produksi. Bila batch dipilih dan barang punya komposisi aktif,
     * material otomatis dikurangi dari gudang material batch. Atribut
     * `material_warehouse_id` opsional menimpa gudang material batch, dipakai
     * modul hasil produksi untuk mengikuti pengaturan per divisi. Atribut
     * `consume_components` bernilai false membuat hasil produksi dicatat tanpa
     * memotong material.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function recordProductionOutput(array $attributes): InventoryMovement
    {
        $quantity = (float) ($attributes['quantity'] ?? 0);

        $this->ensurePositiveQuantity($quantity);

        if (! (bool) ($attributes['consume_components'] ?? true)) {
            return $this->record($attributes);
        }

        $item = Item::query()
            ->with('components.componentItem')
            ->find($attributes['item_id'] ?? null);

        $batch = filled($attributes['production_batch_id'] ?? null)
            ? ProductionBatch::query()->find($attributes['production_batch_id'])
            : null;

        if (! $item || ! $batch) {
            return $this->record($attributes);
        }

        $components = $item->components
            ->where('is_active', true)
            ->map(fn (ItemComponent $component): array => [
                'item_id' => $component->component_item_id,
                'item' => $component->componentItem,
                'quantity' => round((float) $component->quantity * $quantity, 3),
            ])
            ->filter(fn (array $component): bool => $component['quantity'] > 0)
            ->values();

        if ($components->isEmpty()) {
            return $this->record($attributes);
        }

        $materialWarehouseId = $attributes['material_warehouse_id']
            ?? $batch->material_warehouse_id
            ?? $attributes['warehouse_id'];

        $shortages = [];

        foreach ($components as $component) {
            $onHand = $this->onHand($component['item_id'], $materialWarehouseId);

            if ($onHand < $component['quantity']) {
                $shortages[] = ($component['item']?->item_code ?? $component['item_id'])
                    .' butuh '.Number::format($component['quantity'], maxPrecision: 3, locale: app()->getLocale())
                    .', tersedia '.Number::format($onHand, maxPrecision: 3, locale: app()->getLocale());
            }
        }

        if ($shortages !== []) {
            throw ValidationException::withMessages([
                'quantity' => 'Stok material tidak mencukupi — '.implode('; ', $shortages).'.',
            ]);
        }

        return DB::transaction(function () use ($attributes, $components, $materialWarehouseId): InventoryMovement {
            $output = $this->record($attributes);

            foreach ($components as $component) {
                $this->record([
                    'type' => InventoryMovement::TYPE_OUT_PRODUCTION,
                    'item_id' => $component['item_id'],
                    'warehouse_id' => $materialWarehouseId,
                    'quantity' => $component['quantity'],
                    'production_batch_id' => $output->production_batch_id,
                    'parent_movement_id' => $output->getKey(),
                    'occurred_at' => $output->occurred_at,
                    'reference' => $output->reference,
                    'note' => "Pemakaian otomatis untuk hasil produksi {$output->item->item_code}",
                ]);
            }

            return $output;
        });
    }

    /**
     * Pindahkan stok antar gudang. Menghasilkan dua transaksi: keluar dan masuk.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{0: InventoryMovement, 1: InventoryMovement}
     */
    public function transfer(array $attributes): array
    {
        $quantity = (float) ($attributes['quantity'] ?? 0);

        $this->ensurePositiveQuantity($quantity);

        $originId = $attributes['warehouse_id'] ?? null;
        $destinationId = $attributes['destination_warehouse_id'] ?? null;

        if (blank($originId) || blank($destinationId)) {
            throw ValidationException::withMessages([
                'destination_warehouse_id' => 'Gudang asal dan gudang tujuan wajib dipilih.',
            ]);
        }

        if ((int) $originId === (int) $destinationId) {
            throw ValidationException::withMessages([
                'destination_warehouse_id' => 'Gudang tujuan harus berbeda dari gudang asal.',
            ]);
        }

        return DB::transaction(function () use ($attributes, $quantity, $originId, $destinationId): array {
            $groupId = (string) Str::uuid();

            $common = [
                'item_id' => $attributes['item_id'],
                'quantity' => $quantity,
                'production_batch_id' => $attributes['production_batch_id'] ?? null,
                'item_request_id' => $attributes['item_request_id'] ?? null,
                'transfer_group_id' => $groupId,
                'occurred_at' => $attributes['occurred_at'] ?? now(),
                'reference' => $attributes['reference'] ?? null,
                'note' => $attributes['note'] ?? null,
                'created_by' => $attributes['created_by'] ?? Auth::id(),
            ];

            $out = InventoryMovement::create([
                ...$common,
                'type' => InventoryMovement::TYPE_TRANSFER_OUT,
                'warehouse_id' => $originId,
            ]);

            $this->applyDelta($out->item_id, $out->warehouse_id, -$quantity);

            $in = InventoryMovement::create([
                ...$common,
                'type' => InventoryMovement::TYPE_TRANSFER_IN,
                'warehouse_id' => $destinationId,
            ]);

            $this->applyDelta($in->item_id, $in->warehouse_id, $quantity);

            return [$out, $in];
        });
    }

    /**
     * Pindahkan beberapa barang sekaligus dari satu gudang asal ke gudang tujuan.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<int, array{0: InventoryMovement, 1: InventoryMovement}>
     */
    public function transferMany(array $attributes): array
    {
        $originId = $attributes['warehouse_id'] ?? null;
        $destinationId = $attributes['destination_warehouse_id'] ?? null;

        if (blank($originId) || blank($destinationId)) {
            throw ValidationException::withMessages([
                'destination_warehouse_id' => 'Gudang asal dan gudang tujuan wajib dipilih.',
            ]);
        }

        if ((int) $originId === (int) $destinationId) {
            throw ValidationException::withMessages([
                'destination_warehouse_id' => 'Gudang tujuan harus berbeda dari gudang asal.',
            ]);
        }

        $quantities = [];

        foreach ((array) ($attributes['items'] ?? []) as $item) {
            $itemId = (string) ($item['item_id'] ?? '');
            $quantity = (float) ($item['quantity'] ?? 0);

            if (blank($itemId) || $quantity <= 0) {
                continue;
            }

            $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $quantity;
        }

        if ($quantities === []) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu barang dengan jumlah lebih dari 0.',
            ]);
        }

        $itemCodes = Item::query()
            ->whereIn('id', array_keys($quantities))
            ->pluck('item_code', 'id');

        $shortages = [];

        foreach ($quantities as $itemId => $quantity) {
            $onHand = $this->onHand($itemId, $originId);

            if ($onHand < $quantity) {
                $shortages[] = ($itemCodes[$itemId] ?? $itemId)
                    .' butuh '.Number::format($quantity, maxPrecision: 3, locale: app()->getLocale())
                    .', tersedia '.Number::format($onHand, maxPrecision: 3, locale: app()->getLocale());
            }
        }

        if ($shortages !== []) {
            throw ValidationException::withMessages([
                'items' => 'Stok tidak mencukupi — '.implode('; ', $shortages).'.',
            ]);
        }

        $reference = filled($attributes['reference'] ?? null)
            ? $attributes['reference']
            : 'PINDAH-'.now()->format('Ymd-His');

        return DB::transaction(function () use ($attributes, $quantities, $originId, $destinationId, $reference): array {
            $movements = [];

            foreach ($quantities as $itemId => $quantity) {
                $movements[] = $this->transfer([
                    'item_id' => $itemId,
                    'warehouse_id' => $originId,
                    'destination_warehouse_id' => $destinationId,
                    'quantity' => $quantity,
                    'production_batch_id' => $attributes['production_batch_id'] ?? null,
                    'item_request_id' => $attributes['item_request_id'] ?? null,
                    'occurred_at' => $attributes['occurred_at'] ?? now(),
                    'reference' => $reference,
                    'note' => $attributes['note'] ?? null,
                    'created_by' => $attributes['created_by'] ?? Auth::id(),
                ]);
            }

            return $movements;
        });
    }

    /**
     * Hapus transaksi dan kembalikan saldo stok. Bila bagian dari pindah gudang,
     * kedua baris (keluar & masuk) dihapus sekaligus.
     */
    public function delete(InventoryMovement $movement): void
    {
        DB::transaction(function () use ($movement): void {
            $movements = $movement->transfer_group_id
                ? InventoryMovement::query()
                    ->where('transfer_group_id', $movement->transfer_group_id)
                    ->get()
                : collect([$movement]);

            $children = InventoryMovement::query()
                ->whereIn('parent_movement_id', $movements->pluck('id')->all())
                ->get();

            foreach ($children as $child) {
                $this->reverse($child);
                $child->externalSyncedBarangs()->delete();
                $child->delete();
            }

            foreach ($movements as $item) {
                $this->reverse($item);
                $item->externalSyncedBarangs()->delete();
                $item->delete();
            }
        });
    }

    /**
     * Ubah batch produksi pada transaksi terpilih tanpa mengubah jumlah maupun saldo stok.
     *
     * @param  array<int, string>  $movementIds
     * @return int Jumlah transaksi yang diperbarui.
     */
    public function updateBatch(array $movementIds, ?string $productionBatchId): int
    {
        $ids = collect($movementIds)->filter()->unique()->values()->all();

        if ($ids === []) {
            return 0;
        }

        if (filled($productionBatchId)) {
            $batch = ProductionBatch::query()->find($productionBatchId);

            if (! $batch) {
                throw ValidationException::withMessages([
                    'production_batch_id' => 'Batch produksi tidak ditemukan.',
                ]);
            }

            if ($batch->status === ProductionBatch::STATUS_CANCELLED && $this->hasMovementsOutsideBatch($ids, $productionBatchId)) {
                throw ValidationException::withMessages([
                    'production_batch_id' => 'Batch produksi sudah dibatalkan sehingga tidak bisa dipilih.',
                ]);
            }
        }

        return InventoryMovement::query()
            ->whereKey($ids)
            ->update(['production_batch_id' => $productionBatchId]);
    }

    /**
     * Cek apakah ada transaksi terpilih yang batch-nya bukan batch yang diminta.
     *
     * @param  array<int, string>  $movementIds
     */
    private function hasMovementsOutsideBatch(array $movementIds, string $productionBatchId): bool
    {
        return InventoryMovement::query()
            ->whereKey($movementIds)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('production_batch_id')
                ->orWhere('production_batch_id', '!=', $productionBatchId))
            ->exists();
    }

    private function reverse(InventoryMovement $movement): void
    {
        $quantity = (float) $movement->quantity;

        if ($movement->isIncoming()) {
            $onHand = $this->onHand($movement->item_id, $movement->warehouse_id);

            if ($onHand < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Transaksi tidak dapat dihapus karena stok '
                        .($movement->item?->item_name ?? $movement->item_id)
                        .' sudah terpakai. Stok saat ini '
                        .Number::format($onHand, maxPrecision: 3, locale: app()->getLocale())
                        .', sedangkan pembatalan membutuhkan '
                        .Number::format($quantity, maxPrecision: 3, locale: app()->getLocale())
                        .'.',
                ]);
            }
        }

        $delta = $movement->isIncoming() ? -1 * $quantity : $quantity;

        $this->applyDelta($movement->item_id, $movement->warehouse_id, $delta);
    }

    private function onHand(string $itemId, int|string|null $warehouseId): float
    {
        if (blank($warehouseId)) {
            return 0.0;
        }

        return (float) InventoryBalance::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->value('quantity_on_hand');
    }

    private function applyDelta(string $itemId, int|string $warehouseId, float $delta): void
    {
        /** @var InventoryBalance|null $balance */
        $balance = InventoryBalance::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if (! $balance) {
            $balance = new InventoryBalance([
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'quantity_on_hand' => 0,
                'minimum_quantity' => 0,
            ]);
        }

        $current = (float) $balance->quantity_on_hand;
        $newQuantity = $current + $delta;

        if ($newQuantity < 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stok tidak mencukupi. Stok saat ini '.Number::format($current, maxPrecision: 3, locale: app()->getLocale()).'.',
            ]);
        }

        $balance->quantity_on_hand = $newQuantity;
        $balance->save();
    }

    private function ensurePositiveQuantity(float $quantity): void
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah harus lebih besar dari 0.',
            ]);
        }
    }
}
