<?php

namespace App\Services;

use App\Models\Division;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ProductionBatch;
use App\Models\Vendor;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Menyusun data laporan transaksi stok dari filter yang aktif pada halaman
 * Transaksi Stok (divisi, jenis, gudang, barang, vendor, batch, rentang
 * tanggal, dan pencarian).
 */
class StockTransactionReportService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $search = filled($filters['search'] ?? null) ? trim((string) $filters['search']) : null;

        return InventoryMovement::query()
            ->with(['item.division', 'item.baseUom', 'warehouse', 'productionBatch', 'vendor'])
            ->when(
                filled($filters['division_id'] ?? null),
                fn (Builder $query): Builder => $query->whereHas(
                    'item',
                    fn (Builder $query): Builder => $query->where('division_id', $filters['division_id']),
                ),
            )
            ->when(
                filled($filters['type'] ?? null),
                fn (Builder $query): Builder => $query->where('type', $filters['type']),
            )
            ->when(
                filled($filters['warehouse_id'] ?? null),
                fn (Builder $query): Builder => $query->where('warehouse_id', $filters['warehouse_id']),
            )
            ->when(
                filled($filters['item_id'] ?? null),
                fn (Builder $query): Builder => $query->where('item_id', $filters['item_id']),
            )
            ->when(
                filled($filters['vendor_id'] ?? null),
                fn (Builder $query): Builder => $query->where('vendor_id', $filters['vendor_id']),
            )
            ->when(
                filled($filters['production_batch_id'] ?? null),
                fn (Builder $query): Builder => $query->where('production_batch_id', $filters['production_batch_id']),
            )
            ->when(
                filled($filters['from'] ?? null),
                fn (Builder $query): Builder => $query->whereDate('occurred_at', '>=', $filters['from']),
            )
            ->when(
                filled($filters['until'] ?? null),
                fn (Builder $query): Builder => $query->whereDate('occurred_at', '<=', $filters['until']),
            )
            ->when(
                $search !== null,
                fn (Builder $query): Builder => $query->where(
                    fn (Builder $query): Builder => $query
                        ->whereHas('item', fn (Builder $query): Builder => $query
                            ->where('item_code', 'like', "%{$search}%")
                            ->orWhere('item_name', 'like', "%{$search}%"))
                        ->orWhereHas('warehouse', fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('vendor', fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('productionBatch', fn (Builder $query): Builder => $query->where('batch_code', 'like', "%{$search}%")),
                ),
            )
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *     movements: Collection<int, InventoryMovement>,
     *     types: array<int, array{type: string, label: string, incoming: float, outgoing: float, movements: int}>,
     *     warehouses: array<int, array{warehouse: string, incoming: float, outgoing: float, movements: int}>,
     *     total_incoming: float,
     *     total_outgoing: float,
     *     movement_count: int,
     *     period: string,
     *     filters: array{division: ?string, type: ?string, warehouse: ?string, item: ?string, vendor: ?string, batch: ?string, from: ?string, until: ?string, search: ?string},
     *     generated_at: Carbon
     * }
     */
    public function build(array $filters): array
    {
        $movements = $this->query($filters)->get();

        return [
            'movements' => $movements,
            'types' => $this->typeSummaries($movements),
            'warehouses' => $this->warehouseSummaries($movements),
            'total_incoming' => $this->sumIncoming($movements),
            'total_outgoing' => $this->sumOutgoing($movements),
            'movement_count' => $movements->count(),
            'period' => $this->periodLabel($filters),
            'filters' => [
                'division' => $this->divisionLabel($filters['division_id'] ?? null),
                'type' => $this->typeLabel($filters['type'] ?? null),
                'warehouse' => $this->warehouseLabel($filters['warehouse_id'] ?? null),
                'item' => $this->itemLabel($filters['item_id'] ?? null),
                'vendor' => $this->vendorLabel($filters['vendor_id'] ?? null),
                'batch' => $this->batchLabel($filters['production_batch_id'] ?? null),
                'from' => filled($filters['from'] ?? null) ? (string) $filters['from'] : null,
                'until' => filled($filters['until'] ?? null) ? (string) $filters['until'] : null,
                'search' => filled($filters['search'] ?? null) ? trim((string) $filters['search']) : null,
            ],
            'generated_at' => Carbon::now(),
        ];
    }

    /**
     * @param  Collection<int, InventoryMovement>  $movements
     * @return array<int, array{type: string, label: string, incoming: float, outgoing: float, movements: int}>
     */
    private function typeSummaries(Collection $movements): array
    {
        $options = InventoryMovement::typeOptions();
        $order = array_flip(array_keys($options));

        return $movements
            ->groupBy(fn (InventoryMovement $movement): string => $movement->type)
            ->map(fn (Collection $rows, string $type): array => [
                'type' => $type,
                'label' => $options[$type] ?? $type,
                'incoming' => $this->sumIncoming($rows),
                'outgoing' => $this->sumOutgoing($rows),
                'movements' => $rows->count(),
            ])
            ->sortBy(fn (array $row): int => $order[$row['type']] ?? PHP_INT_MAX)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, InventoryMovement>  $movements
     * @return array<int, array{warehouse: string, incoming: float, outgoing: float, movements: int}>
     */
    private function warehouseSummaries(Collection $movements): array
    {
        return $movements
            ->groupBy(fn (InventoryMovement $movement): string => $movement->warehouse?->name ?? '—')
            ->map(fn (Collection $rows, string $warehouse): array => [
                'warehouse' => $warehouse,
                'incoming' => $this->sumIncoming($rows),
                'outgoing' => $this->sumOutgoing($rows),
                'movements' => $rows->count(),
            ])
            ->sortBy(fn (array $row): string => $row['warehouse'] === '—' ? '' : $row['warehouse'])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, InventoryMovement>  $movements
     */
    private function sumIncoming(Collection $movements): float
    {
        return (float) $movements
            ->filter(fn (InventoryMovement $movement): bool => $movement->isIncoming())
            ->sum(fn (InventoryMovement $movement): float => (float) $movement->quantity);
    }

    /**
     * @param  Collection<int, InventoryMovement>  $movements
     */
    private function sumOutgoing(Collection $movements): float
    {
        return (float) $movements
            ->reject(fn (InventoryMovement $movement): bool => $movement->isIncoming())
            ->sum(fn (InventoryMovement $movement): float => (float) $movement->quantity);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function periodLabel(array $filters): string
    {
        $from = filled($filters['from'] ?? null)
            ? Carbon::parse($filters['from'])->locale('id')->translatedFormat('d M Y')
            : null;

        $until = filled($filters['until'] ?? null)
            ? Carbon::parse($filters['until'])->locale('id')->translatedFormat('d M Y')
            : null;

        return match (true) {
            $from !== null && $until !== null => $from.' – '.$until,
            $from !== null => 'Sejak '.$from,
            $until !== null => 'Sampai '.$until,
            default => 'Semua tanggal',
        };
    }

    private function typeLabel(mixed $type): ?string
    {
        if (blank($type)) {
            return null;
        }

        return InventoryMovement::typeOptions()[$type] ?? (string) $type;
    }

    private function divisionLabel(mixed $divisionId): ?string
    {
        if (blank($divisionId)) {
            return null;
        }

        return Division::query()->whereKey($divisionId)->value('name');
    }

    private function warehouseLabel(mixed $warehouseId): ?string
    {
        if (blank($warehouseId)) {
            return null;
        }

        return Warehouse::query()->whereKey($warehouseId)->value('name');
    }

    private function itemLabel(mixed $itemId): ?string
    {
        if (blank($itemId)) {
            return null;
        }

        $item = Item::query()->find($itemId);

        return $item ? "{$item->item_code} — {$item->item_name}" : null;
    }

    private function vendorLabel(mixed $vendorId): ?string
    {
        if (blank($vendorId)) {
            return null;
        }

        return Vendor::query()->whereKey($vendorId)->value('name');
    }

    private function batchLabel(mixed $batchId): ?string
    {
        if (blank($batchId)) {
            return null;
        }

        return ProductionBatch::query()->whereKey($batchId)->value('batch_code');
    }
}
