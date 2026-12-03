<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreignId('division_id')
                ->nullable()
                ->after('warehouse_id')
                ->constrained('divisions')
                ->nullOnDelete();
        });

        // Sebelumnya form hasil produksi membatasi barang sesuai divisi terpilih,
        // jadi divisi barang pada data lama sama dengan divisi pembuatnya.
        DB::table('inventory_movements')
            ->where('type', 'in_production')
            ->whereNull('division_id')
            ->update([
                'division_id' => DB::raw('(select division_id from items where items.id = inventory_movements.item_id)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('division_id');
        });
    }
};
