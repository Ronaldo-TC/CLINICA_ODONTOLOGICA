<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radiologias', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('descripcion', 100);
            $table->string('observacion', 100);
            $table->string('estado', 50);
            $table->unsignedBigInteger('usuario_id');
            $table->unsignedBigInteger('caja_id');
            $table->unsignedBigInteger('clinica_id');
            $table->unsignedBigInteger('paciente_id')->nullable();
            $table->unsignedBigInteger('remision_id')->nullable();
            $table->unsignedBigInteger('solicitud_radiologica_id')->nullable();
            $table->string('archivo_ruta', 500)->default('');
            $table->dateTime('fecha_toma')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['solicitud_radiologica_id'], 'radiologias_solicitud_radiologica_id_unique');
            $table->index(['usuario_id'], 'radiologias_usuario_id_foreign');
            $table->index(['caja_id'], 'radiologias_caja_id_foreign');
            $table->index(['paciente_id'], 'radiologias_paciente_id_foreign');
            $table->index(['remision_id'], 'radiologias_remision_id_foreign');
            $table->index(['clinica_id'], 'radiologias_clinica_id_index');
            $table->index(['estado'], 'radiologias_estado_index');
            $table->index(['fecha_toma'], 'radiologias_fecha_toma_index');
            $table->foreign(['caja_id'], 'radiologias_caja_id_foreign')->references(['id'])->on('cajas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['clinica_id'], 'radiologias_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['paciente_id'], 'radiologias_paciente_id_foreign')->references(['id'])->on('pacientes')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['remision_id'], 'radiologias_remision_id_foreign')->references(['id'])->on('remisiones')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['solicitud_radiologica_id'], 'radiologias_solicitud_radiologica_id_foreign')->references(['id'])->on('solicitudes_radiologicas')->restrictOnDelete();
            $table->foreign(['usuario_id'], 'radiologias_usuario_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('radiologias', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('radiologias');
    }
};
