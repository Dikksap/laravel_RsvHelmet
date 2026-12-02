<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'division_id',
    'material_warehouse_id',
    'output_warehouse_id',
    'production_batch_id',
])]
class ProductionSetting extends Model
{
    /**
     * Ambil baris pengaturan default (tanpa divisi), buat bila belum ada.
     */
    public static function current(): self
    {
        return static::query()->whereNull('division_id')->firstOrCreate([]);
    }

    /**
     * Pengaturan yang berlaku untuk sebuah divisi: baris divisi bila ada,
     * jika tidak maka baris default. Tiap kolom gudang boleh kosong sehingga
     * pemanggil bisa memakai fallback gudang batch secara terpisah.
     */
    public static function resolveFor(?int $divisionId): ?self
    {
        if (filled($divisionId)) {
            $override = static::query()
                ->where('division_id', $divisionId)
                ->first();

            if ($override !== null) {
                return $override;
            }
        }

        return static::query()->whereNull('division_id')->first();
    }

    /**
     * Sama seperti resolveFor tetapi membuat baris default baru bila belum ada.
     */
    public static function forDivision(?int $divisionId): self
    {
        return static::resolveFor($divisionId) ?? static::current();
    }

    /**
     * Muat semua pengaturan dalam satu kueri untuk resolusi per baris.
     * Kunci `__default` selalu ada (boleh null) supaya pemanggil bisa memakai
     * null-safe operator tanpa memeriksa keberadaan kunci.
     *
     * @return array<string|int, self|null>
     */
    public static function mapByDivision(): array
    {
        $settings = static::query()
            ->with([
                'materialWarehouse:id,name',
                'outputWarehouse:id,name',
            ])
            ->get();

        $map = ['__default' => $settings->firstWhere('division_id', null)];

        foreach ($settings as $setting) {
            if ($setting->division_id !== null) {
                $map[(int) $setting->division_id] = $setting;
            }
        }

        return $map;
    }

    public function isConfigured(): bool
    {
        return filled($this->material_warehouse_id) || filled($this->output_warehouse_id);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function materialWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'material_warehouse_id');
    }

    public function outputWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'output_warehouse_id');
    }

    public function productionBatch(): BelongsTo
    {
        return $this->belongsTo(ProductionBatch::class);
    }
}
