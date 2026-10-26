<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_tratamiento_usados', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('insumo_solicitado_id')->nullable();
            $table->unsignedBigInteger('insumo_solicitado_detalle_id')->nullable();
            $table->unsignedBigInteger('sesion_atencion_id')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->unsignedBigInteger('insumo_id');
            $table->unsignedBigInteger('tratamiento_realizado_id')->nullable();
            $table->decimal('cantidad_solicitada', 10, 2)->default('0.00');
            $table->decimal('cantidad_usada', 10, 2)->default('0.00');
            $table->decimal('costo_al_momento', 10, 2)->default('0.00');
            $table->date('fecha_uso')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['insumo_solicitado_id'], 'insumos_tratamiento_usados_insumo_solicitado_id_foreign');
            $table->index(['insumo_solicitado_detalle_id'], 'insumos_tratamiento_usados_insumo_solicitado_detalle_id_foreign');
            $table->index(['sesion_atencion_id'], 'insumos_tratamiento_usados_sesion_atencion_id_foreign');
            $table->index(['usuario_id'], 'insumos_tratamiento_usados_usuario_id_foreign');
            $table->index(['insumo_id'], 'insumos_tratamiento_usados_insumo_id_foreign');
            $table->index(['tratamiento_realizado_id'], 'insumos_tratamiento_usados_tratamiento_realizado_id_foreign');
            $table->foreign(['insumo_id'], 'insumos_tratamiento_usados_insumo_id_foreign')->references(['id'])->on('insumos')->restrictOnDelete();
            $table->foreign(['insumo_solicitado_detalle_id'], 'insumos_tratamiento_usados_insumo_solicitado_detalle_id_foreign')->references(['id'])->on('insumos_solicitados_detalle')->nullOnDelete();
            $table->foreign(['insumo_solicitado_id'], 'insumos_tratamiento_usados_insumo_solicitado_id_foreign')->references(['id'])->on('insumos_solicitados')->nullOnDelete();
            $table->foreign(['sesion_atencion_id'], 'insumos_tratamiento_usados_sesion_atencion_id_foreign')->references(['id'])->on('sesiones_atencion')->nullOnDelete();
            $table->foreign(['tratamiento_realizado_id'], 'insumos_tratamiento_usados_tratamiento_realizado_id_foreign')->references(['id'])->on('tratamientos_realizados')->nullOnDelete();
            $table->foreign(['usuario_id'], 'insumos_tratamiento_usados_usuario_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('insumos_tratamiento_usados', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('insumos_tratamiento_usados');
    }
};
