<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_radiologicas', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('historia_clinica_id');
            $table->unsignedBigInteger('paciente_id');
            $table->unsignedBigInteger('clinica_id');
            $table->unsignedBigInteger('solicitante_id');
            $table->unsignedBigInteger('docente_id');
            $table->unsignedBigInteger('revisado_por')->nullable();
            $table->string('estado', 30)->default('pendiente');
            $table->string('descripcion', 150);
            $table->text('observacion')->nullable();
            $table->decimal('costo_autorizado', 10, 2)->nullable();
            $table->dateTime('fecha_revision')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['paciente_id'], 'solicitudes_radiologicas_paciente_id_foreign');
            $table->index(['clinica_id'], 'solicitudes_radiologicas_clinica_id_foreign');
            $table->index(['solicitante_id'], 'solicitudes_radiologicas_solicitante_id_foreign');
            $table->index(['docente_id'], 'solicitudes_radiologicas_docente_id_foreign');
            $table->index(['revisado_por'], 'solicitudes_radiologicas_revisado_por_foreign');
            $table->index(['historia_clinica_id', 'estado'], 'sol_rad_historia_estado_index');
            $table->foreign(['clinica_id'], 'solicitudes_radiologicas_clinica_id_foreign')->references(['id'])->on('clinicas')->restrictOnDelete();
            $table->foreign(['docente_id'], 'solicitudes_radiologicas_docente_id_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['historia_clinica_id'], 'solicitudes_radiologicas_historia_clinica_id_foreign')->references(['id'])->on('historias_clinicas')->cascadeOnDelete();
            $table->foreign(['paciente_id'], 'solicitudes_radiologicas_paciente_id_foreign')->references(['id'])->on('pacientes')->restrictOnDelete();
            $table->foreign(['revisado_por'], 'solicitudes_radiologicas_revisado_por_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['solicitante_id'], 'solicitudes_radiologicas_solicitante_id_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_radiologicas', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('solicitudes_radiologicas');
    }
};
