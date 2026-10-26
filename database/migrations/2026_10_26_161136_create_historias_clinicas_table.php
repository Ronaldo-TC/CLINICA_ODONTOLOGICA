<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historias_clinicas', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('remision_id')->nullable();
            $table->unsignedBigInteger('admision_id');
            $table->unsignedBigInteger('paciente_id');
            $table->unsignedBigInteger('clinica_id');
            $table->string('estado', 50)->default('');
            $table->string('archivo_nombre', 100)->default('');
            $table->text('archivo')->nullable();
            $table->string('archivo_hash', 50)->nullable();
            $table->boolean('autorizado')->default(false);
            $table->unsignedBigInteger('estudiante_id');
            $table->unsignedBigInteger('especialidad_estudiante');
            $table->unsignedBigInteger('docente_id');
            $table->unsignedBigInteger('especialidad_docente');
            $table->text('revision_docente')->nullable();
            $table->boolean('revision_cualquiera')->default(false);
            $table->boolean('estado_revision')->default(false);
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['remision_id'], 'historias_clinicas_remision_id_foreign');
            $table->index(['admision_id'], 'historias_clinicas_admision_id_foreign');
            $table->index(['paciente_id'], 'historias_clinicas_paciente_id_foreign');
            $table->index(['clinica_id'], 'historias_clinicas_clinica_id_foreign');
            $table->index(['estudiante_id', 'especialidad_estudiante'], 'historias_clinicas_estudiante_id_especialidad_estudiante_foreign');
            $table->index(['docente_id', 'especialidad_docente'], 'historias_clinicas_docente_id_especialidad_docente_foreign');
            $table->foreign(['admision_id'], 'historias_clinicas_admision_id_foreign')->references(['id'])->on('admisiones')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['clinica_id'], 'historias_clinicas_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['docente_id', 'especialidad_docente'], 'historias_clinicas_docente_id_especialidad_docente_foreign')->references(['usuario_id', 'clinica_id'])->on('especialidades')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['docente_id'], 'historias_clinicas_docente_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['estudiante_id', 'especialidad_estudiante'], 'historias_clinicas_estudiante_id_especialidad_estudiante_foreign')->references(['usuario_id', 'clinica_id'])->on('especialidades')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['estudiante_id'], 'historias_clinicas_estudiante_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['paciente_id'], 'historias_clinicas_paciente_id_foreign')->references(['id'])->on('pacientes')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['remision_id'], 'historias_clinicas_remision_id_foreign')->references(['id'])->on('remisiones')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('historias_clinicas', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('historias_clinicas');
    }
};
