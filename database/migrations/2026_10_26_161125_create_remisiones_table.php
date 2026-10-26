<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remisiones', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('admision_id');
            $table->unsignedBigInteger('paciente_id');
            $table->unsignedBigInteger('clinica_id');
            $table->unsignedBigInteger('tratamiento_propuesto_id')->nullable();
            $table->text('observacion_propuesta')->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->unsignedBigInteger('estudiante_id')->nullable();
            $table->unsignedBigInteger('docente_id')->nullable();
            $table->unsignedBigInteger('asignado_por')->nullable();
            $table->timestamp('fecha_asignacion')->nullable();
            $table->boolean('habilitado')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['admision_id'], 'remisiones_admision_id_foreign');
            $table->index(['paciente_id'], 'remisiones_paciente_id_foreign');
            $table->index(['clinica_id'], 'remisiones_clinica_id_foreign');
            $table->index(['estudiante_id'], 'remisiones_estudiante_id_foreign');
            $table->index(['docente_id'], 'remisiones_docente_id_foreign');
            $table->index(['asignado_por'], 'remisiones_asignado_por_foreign');
            $table->index(['tratamiento_propuesto_id'], 'remisiones_tratamiento_propuesto_id_index');
            $table->foreign(['admision_id'], 'remisiones_admision_id_foreign')->references(['id'])->on('admisiones')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['asignado_por'], 'remisiones_asignado_por_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['clinica_id'], 'remisiones_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['docente_id'], 'remisiones_docente_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['estudiante_id'], 'remisiones_estudiante_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['paciente_id'], 'remisiones_paciente_id_foreign')->references(['id'])->on('pacientes')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['tratamiento_propuesto_id'], 'remisiones_tratamiento_propuesto_id_foreign')->references(['id'])->on('tratamientos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('remisiones', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('remisiones');
    }
};
