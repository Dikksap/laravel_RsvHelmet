<?php

namespace App\Services;

use App\Models\Division;
use App\Models\InventoryMovement;
use App\Models\ProductionBatch;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Menyusun data laporan hasil produksi dari filter yang aktif pada halaman
 * Daftar Hasil Produksi (divisi, batch, gudang hasil, rentang tanggal, dan
 * pencarian).
 */
class ProductionOutputReportService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $search = filled($filters['search'] ?? null) ? trim((string) $filters['search']) : null;

        return InventoryMovement::query()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->with(['item.division', 'item.baseUom', 'warehouse', 'productionBatch'])
            ->when(
                filled($filters['division_id'] ?? null),
                fn (Builder $query): Builder => $query->whereHas(
                    'item',
                    fn (Builder $query): Builder => $query->where('division_id', $filters['division_id']),
                ),
            )
            ->when(
                filled($filters['production_batch_id'] ?? null),
                fn (Builder $query): Builder => $query->where('production_batch_id', $filters['production_batch_id']),
            )
            ->when(
                filled($filters['warehouse_id'] ?? null),
                fn (Builder $query): Builder => $query->where('warehouse_id', $filters['warehouse_id']),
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
                        ->orWhereHas('item.division', fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('productionBatch', fn (Builder $query): Builder => $query->where('batch_code', 'like', "%{$search}%"))
                        ->orWhereHas('warehouse', fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%")),
                ),
            )
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *     movements: Collection<int, InventoryMovement>,
     *     divisions: array<int, array{division: string, quantity: float, movements: int}>,
     *     items: array<int, array{item_code: string, item_name: string, uom: ?string, quantity: float, movements: int}>,
     *     total_quantity: float,
     *     movement_count: int,
     *     period: string,
     *     filters: array{division: ?string, batch: ?string, warehouse: ?string, from: ?string, until: ?string, search: ?string},
     *     generated_at: Carbon
     * }
     */
    public function build(array $filters): array
    {
        $movements = $this->query($filters)->get();

        $divisions = $movements
            ->groupBy(fn (InventoryMovement $movement): string => $movement->item?->division?->name ?? '—')
            ->map(fn (Collection $rows, string $division): array => [
                'division' => $division,
                'quantity' => (float) $rows->sum(fn (InventoryMovement $movement): float => (float) $movement->quantity),
                'movements' => $rows->count(),
            ])
            ->sortBy(fn (array $row): string => $row['division'] === '—' ? '' : $row['division'])
            ->values()
            ->all();

        $items = $movements
            ->groupBy(fn (InventoryMovement $movement): string => (string) $movement->item_id)
            ->map(function (Collection $rows): array {
                $item = $rows->first()?->item;

                return [
                    'item_code' => $item?->item_code ?? '—',
                    'item_name' => $item?->item_name ?? '—',
                    'uom' => $item?->baseUom?->code,
                    'quantity' => (float) $rows->sum(fn (InventoryMovement $movement): float => (float) $movement->quantity),
                    'movements' => $rows->count(),
                ];
            })
            ->sortBy('item_name')
            ->values()
            ->all();

        return [
            'movements' => $movements,
            'divisions' => $divisions,
            'items' => $items,
            'total_quantity' => (float) $movements->sum(fn (InventoryMovement $movement): float => (float) $movement->quantity),
            'movement_count' => $movements->count(),
            'period' => $this->periodLabel($filters),
            'filters' => [
                'division' => $this->divisionLabel($filters['division_id'] ?? null),
                'batch' => $this->batchLabel($filters['production_batch_id'] ?? null),
                'warehouse' => $this->warehouseLabel($filters['warehouse_id'] ?? null),
                'from' => filled($filters['from'] ?? null) ? (string) $filters['from'] : null,
                'until' => filled($filters['until'] ?? null) ? (string) $filters['until'] : null,
                'search' => filled($filters['search'] ?? null) ? trim((string) $filters['search']) : null,
            ],
            'generated_at' => Carbon::now(),
        ];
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

    private function divisionLabel(mixed $divisionId): ?string
    {
        if (blank($divisionId)) {
            return null;
        }

        return Division::query()->whereKey($divisionId)->value('name');
    }

    private function batchLabel(mixed $batchId): ?string
    {
        if (blank($batchId)) {
            return null;
        }

        return ProductionBatch::query()->whereKey($batchId)->value('batch_code');
    }

    private function warehouseLabel(mixed $warehouseId): ?string
    {
        if (blank($warehouseId)) {
            return null;
        }

        return Warehouse::query()->whereKey($warehouseId)->value('name');
    }
}
