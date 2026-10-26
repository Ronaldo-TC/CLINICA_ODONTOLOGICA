<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumo_tratamiento', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('tratamiento_id');
            $table->unsignedBigInteger('insumo_id');
            $table->decimal('cantidad', 10, 2)->default('0.00');
            $table->timestamps();
            $table->unique(['tratamiento_id', 'insumo_id'], 'insumo_tratamiento_tratamiento_id_insumo_id_unique');
            $table->index(['insumo_id'], 'insumo_tratamiento_insumo_id_foreign');
            $table->foreign(['insumo_id'], 'insumo_tratamiento_insumo_id_foreign')->references(['id'])->on('insumos')->cascadeOnDelete();
            $table->foreign(['tratamiento_id'], 'insumo_tratamiento_tratamiento_id_foreign')->references(['id'])->on('tratamientos')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insumo_tratamiento');
    }
};
