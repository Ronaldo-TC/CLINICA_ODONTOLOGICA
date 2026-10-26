<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_solicitados_detalle', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('insumo_solicitado_id');
            $table->unsignedBigInteger('insumo_id');
            $table->decimal('cantidad_solicitada', 10, 2);
            $table->decimal('cantidad_entregada', 10, 2)->default('0.00');
            $table->date('fecha')->nullable();
            $table->timestamps();
            $table->unique(['insumo_solicitado_id', 'insumo_id'], 'solicitud_insumo_unico');
            $table->index(['insumo_id'], 'insumos_solicitados_detalle_insumo_id_foreign');
            $table->foreign(['insumo_id'], 'insumos_solicitados_detalle_insumo_id_foreign')->references(['id'])->on('insumos')->restrictOnDelete();
            $table->foreign(['insumo_solicitado_id'], 'insumos_solicitados_detalle_insumo_solicitado_id_foreign')->references(['id'])->on('insumos_solicitados')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insumos_solicitados_detalle');
    }
};
