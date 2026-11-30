<?php

namespace App\Models;

use Database\Factories\ProductionBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'batch_code',
    'status',
    'material_warehouse_id',
    'output_warehouse_id',
    'started_at',
    'finished_at',
    'notes',
    'created_by',
])]
class ProductionBatch extends Model
{
    /** @use HasFactory<ProductionBatchFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'finished_at' => 'date',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT => 'Rencana',
            self::STATUS_RUNNING => 'Berjalan',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductionBatchItem::class);
    }

    /**
     * Pilihan batch untuk form transaksi, tanpa batch yang sudah dibatalkan.
     *
     * @return array<int, string>
     */
    public static function selectableOptions(?string $currentBatchId = null): array
    {
        return self::query()
            ->where(function (Builder $query) use ($currentBatchId): void {
                $query->where('status', '!=', self::STATUS_CANCELLED);

                if (filled($currentBatchId)) {
                    $query->orWhereKey($currentBatchId);
                }
            })
            ->orderByDesc('created_at')
            ->get()
            ->mapWithKeys(fn (ProductionBatch $batch): array => [
                $batch->getKey() => "{$batch->batch_code} ({$batch->status_label})",
            ])
            ->all();
    }

    /**
     * Pastikan batch yang dipilih ada dan belum dibatalkan.
     *
     * @throws ValidationException
     */
    public static function validateSelectable(?string $productionBatchId, string $attribute = 'production_batch_id'): ?string
    {
        if (blank($productionBatchId)) {
            return null;
        }

        $batch = self::query()->find($productionBatchId);

        if (! $batch) {
            throw ValidationException::withMessages([
                $attribute => 'Batch produksi tidak ditemukan.',
            ]);
        }

        if ($batch->status === self::STATUS_CANCELLED) {
            throw ValidationException::withMessages([
                $attribute => 'Batch produksi sudah dibatalkan sehingga tidak bisa dipilih.',
            ]);
        }

        return (string) $batch->getKey();
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ProductionBatchMaterial::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function materialWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'material_warehouse_id');
    }

    public function outputWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'output_warehouse_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusOptions()[$this->status] ?? $this->status;
    }

    public function getTotalPlannedQuantityAttribute(): float
    {
        return (float) $this->items->sum('quantity_planned');
    }

    public function getActualOutputAttribute(): float
    {
        $value = $this->attributes['actual_output'] ?? null;
        if ($value !== null && (float) $value > 0) {
            return (float) $value;
        }

        $movementQty = (float) $this->movements()
            ->where('type', InventoryMovement::TYPE_IN_PRODUCTION)
            ->sum('quantity');

        if ($movementQty > 0) {
            return $movementQty;
        }

        return (float) $this->items->sum('actual_quantity');
    }
}
