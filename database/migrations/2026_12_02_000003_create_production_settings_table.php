<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('production_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')
                ->nullable()
                ->unique()
                ->constrained('divisions')
                ->cascadeOnDelete();
            $table->foreignId('material_warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->nullOnDelete();
            $table->foreignId('output_warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->nullOnDelete();
            $table->foreignId('production_batch_id')
                ->nullable()
                ->constrained('production_batches')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_settings');
    }
};
