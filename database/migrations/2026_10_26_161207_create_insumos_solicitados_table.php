<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_solicitados', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('remision_id')->nullable();
            $table->unsignedBigInteger('usuario_id');
            $table->unsignedBigInteger('historia_clinica_id')->nullable();
            $table->unsignedBigInteger('tratamiento_id')->nullable();
            $table->unsignedBigInteger('clinica_id')->nullable();
            $table->unsignedBigInteger('insumo_tratamiento_id')->nullable();
            $table->unsignedBigInteger('tratamiento_realizado_id')->nullable();
            $table->unsignedBigInteger('sesion_atencion_id')->nullable();
            $table->unsignedBigInteger('docente_id')->nullable();
            $table->unsignedSmallInteger('pieza')->default(0);
            $table->text('insumos')->nullable();
            $table->boolean('docente_autoriza')->default(false);
            $table->boolean('autorizado')->default(false);
            $table->timestamp('fecha_autorizacion')->nullable();
            $table->unsignedBigInteger('aprobado_por')->nullable();
            $table->timestamp('fecha_aprobacion')->nullable();
            $table->unsignedBigInteger('rechazado_por')->nullable();
            $table->timestamp('fecha_rechazo')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->date('fecha_solicitud')->default(DB::raw('(curdate())'));
            $table->text('observaciones')->nullable();
            $table->string('tipo_solicitud', 20)->default('clinica');
            $table->unsignedBigInteger('jefatura_aprobado_por')->nullable();
            $table->timestamp('fecha_aprobacion_jefatura')->nullable();
            $table->unsignedBigInteger('recibido_por')->nullable();
            $table->timestamp('fecha_recepcion')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['remision_id'], 'insumos_solicitados_remision_id_foreign');
            $table->index(['usuario_id'], 'insumos_solicitados_usuario_id_foreign');
            $table->index(['historia_clinica_id'], 'insumos_solicitados_historia_clinica_id_foreign');
            $table->index(['tratamiento_id'], 'insumos_solicitados_tratamiento_id_foreign');
            $table->index(['clinica_id'], 'insumos_solicitados_clinica_id_foreign');
            $table->index(['insumo_tratamiento_id'], 'insumos_solicitados_insumo_tratamiento_id_foreign');
            $table->index(['tratamiento_realizado_id'], 'insumos_solicitados_tratamiento_realizado_id_foreign');
            $table->index(['sesion_atencion_id'], 'insumos_solicitados_sesion_atencion_id_foreign');
            $table->index(['docente_id'], 'insumos_solicitados_docente_id_foreign');
            $table->index(['aprobado_por'], 'insumos_solicitados_aprobado_por_foreign');
            $table->index(['rechazado_por'], 'insumos_solicitados_rechazado_por_foreign');
            $table->index(['jefatura_aprobado_por'], 'insumos_solicitados_jefatura_aprobado_por_foreign');
            $table->index(['recibido_por'], 'insumos_solicitados_recibido_por_foreign');
            $table->foreign(['aprobado_por'], 'insumos_solicitados_aprobado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['clinica_id'], 'insumos_solicitados_clinica_id_foreign')->references(['id'])->on('clinicas')->nullOnDelete();
            $table->foreign(['docente_id'], 'insumos_solicitados_docente_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['historia_clinica_id'], 'insumos_solicitados_historia_clinica_id_foreign')->references(['id'])->on('historias_clinicas')->nullOnDelete();
            $table->foreign(['insumo_tratamiento_id'], 'insumos_solicitados_insumo_tratamiento_id_foreign')->references(['id'])->on('insumos_tratamiento')->nullOnDelete();
            $table->foreign(['jefatura_aprobado_por'], 'insumos_solicitados_jefatura_aprobado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['rechazado_por'], 'insumos_solicitados_rechazado_por_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['recibido_por'], 'insumos_solicitados_recibido_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['remision_id'], 'insumos_solicitados_remision_id_foreign')->references(['id'])->on('remisiones')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['sesion_atencion_id'], 'insumos_solicitados_sesion_atencion_id_foreign')->references(['id'])->on('sesiones_atencion')->nullOnDelete();
            $table->foreign(['tratamiento_id'], 'insumos_solicitados_tratamiento_id_foreign')->references(['id'])->on('tratamientos')->nullOnDelete();
            $table->foreign(['tratamiento_realizado_id'], 'insumos_solicitados_tratamiento_realizado_id_foreign')->references(['id'])->on('tratamientos_realizados')->nullOnDelete();
            $table->foreign(['usuario_id'], 'insumos_solicitados_usuario_id_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('insumos_solicitados', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('insumos_solicitados');
    }
};
