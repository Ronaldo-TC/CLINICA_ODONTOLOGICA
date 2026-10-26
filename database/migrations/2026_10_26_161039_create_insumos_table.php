<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('nombre', 100);
            $table->decimal('cantidad_numerica', 10, 2)->default('0.00');
            $table->string('cantidad', 100)->default('');
            $table->decimal('stock_minimo', 10, 2)->default('0.00');
            $table->decimal('costo_unitario', 10, 2)->default('0.00');
            $table->unsignedBigInteger('insumo_tratamiento_id');
            $table->unsignedBigInteger('clinica_id');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['insumo_tratamiento_id'], 'insumos_insumo_tratamiento_id_foreign');
            $table->index(['clinica_id'], 'insumos_clinica_id_foreign');
            $table->foreign(['clinica_id'], 'insumos_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['insumo_tratamiento_id'], 'insumos_insumo_tratamiento_id_foreign')->references(['id'])->on('insumos_tratamiento')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('insumos', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('insumos');
    }
};
