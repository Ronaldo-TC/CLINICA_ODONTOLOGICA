<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_entregas', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('insumo_solicitado_id');
            $table->unsignedBigInteger('insumo_solicitado_detalle_id');
            $table->unsignedBigInteger('insumo_id');
            $table->unsignedBigInteger('tratamiento_realizado_id')->nullable();
            $table->unsignedBigInteger('sesion_atencion_id')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->decimal('cantidad', 10, 2);
            $table->decimal('costo_unitario', 10, 2)->default('0.00');
            $table->timestamp('fecha_entrega')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['insumo_solicitado_id'], 'insumos_entregas_insumo_solicitado_id_foreign');
            $table->index(['insumo_solicitado_detalle_id'], 'insumos_entregas_insumo_solicitado_detalle_id_foreign');
            $table->index(['insumo_id'], 'insumos_entregas_insumo_id_foreign');
            $table->index(['tratamiento_realizado_id'], 'insumos_entregas_tratamiento_realizado_id_foreign');
            $table->index(['sesion_atencion_id'], 'insumos_entregas_sesion_atencion_id_foreign');
            $table->index(['usuario_id'], 'insumos_entregas_usuario_id_foreign');
            $table->foreign(['insumo_id'], 'insumos_entregas_insumo_id_foreign')->references(['id'])->on('insumos')->restrictOnDelete();
            $table->foreign(['insumo_solicitado_detalle_id'], 'insumos_entregas_insumo_solicitado_detalle_id_foreign')->references(['id'])->on('insumos_solicitados_detalle')->cascadeOnDelete();
            $table->foreign(['insumo_solicitado_id'], 'insumos_entregas_insumo_solicitado_id_foreign')->references(['id'])->on('insumos_solicitados')->cascadeOnDelete();
            $table->foreign(['sesion_atencion_id'], 'insumos_entregas_sesion_atencion_id_foreign')->references(['id'])->on('sesiones_atencion')->nullOnDelete();
            $table->foreign(['tratamiento_realizado_id'], 'insumos_entregas_tratamiento_realizado_id_foreign')->references(['id'])->on('tratamientos_realizados')->nullOnDelete();
            $table->foreign(['usuario_id'], 'insumos_entregas_usuario_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('insumos_entregas', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('insumos_entregas');
    }
};
