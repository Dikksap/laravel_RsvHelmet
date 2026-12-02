<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'division_id',
    'warehouse_id',
    'destination_warehouse_id',
    'production_batch_id',
])]
class ItemRequestSetting extends Model
{
    /**
     * Ambil baris pengaturan default (tanpa divisi), buat bila belum ada.
     */
    public static function current(): self
    {
        return static::query()->whereNull('division_id')->firstOrCreate([]);
    }

    /**
     * Ambil pengaturan yang berlaku untuk sebuah divisi: override divisi bila
     * sudah lengkap, jika tidak maka kembali ke pengaturan default.
     */
    public static function forDivision(?int $divisionId): self
    {
        return static::resolveFor($divisionId) ?? static::current();
    }

    /**
     * Sama seperti forDivision tetapi tanpa membuat baris default baru, cocok
     * untuk pemakaian read-only saat merender halaman.
     */
    public static function resolveFor(?int $divisionId): ?self
    {
        if (filled($divisionId)) {
            $override = static::query()
                ->where('division_id', $divisionId)
                ->whereNotNull('warehouse_id')
                ->whereNotNull('destination_warehouse_id')
                ->first();

            if ($override !== null) {
                return $override;
            }
        }

        return static::query()->whereNull('division_id')->first();
    }

    public function isConfigured(): bool
    {
        return filled($this->warehouse_id) && filled($this->destination_warehouse_id);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function productionBatch(): BelongsTo
    {
        return $this->belongsTo(ProductionBatch::class);
    }
}
