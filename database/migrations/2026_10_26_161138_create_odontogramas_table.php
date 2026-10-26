<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odontogramas', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('admision_id');
            $table->unsignedBigInteger('paciente_id');
            $table->unsignedBigInteger('historia_clinica_id')->nullable();
            $table->integer('version')->default(1);
            $table->enum('tipo', ['inicial', 'evolucion', 'alta', 'control'])->default('inicial');
            $table->enum('estado', ['borrador', 'finalizado', 'anulado'])->default('borrador');
            $table->json('layout_3d')->nullable()->comment('{camera:{x,y,z}, zoom, lights, mesh_map}');
            $table->unsignedBigInteger('usuario_id');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['paciente_id', 'admision_id', 'version'], 'odontogramas_paciente_id_admision_id_version_unique');
            $table->index(['admision_id'], 'odontogramas_admision_id_foreign');
            $table->index(['historia_clinica_id'], 'odontogramas_historia_clinica_id_foreign');
            $table->index(['usuario_id'], 'odontogramas_usuario_id_foreign');
            $table->index(['paciente_id', 'created_at'], 'odontogramas_paciente_id_created_at_index');
            $table->foreign(['admision_id'], 'odontogramas_admision_id_foreign')->references(['id'])->on('admisiones')->cascadeOnDelete();
            $table->foreign(['historia_clinica_id'], 'odontogramas_historia_clinica_id_foreign')->references(['id'])->on('historias_clinicas')->nullOnDelete();
            $table->foreign(['paciente_id'], 'odontogramas_paciente_id_foreign')->references(['id'])->on('pacientes')->cascadeOnDelete();
            $table->foreign(['usuario_id'], 'odontogramas_usuario_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('odontogramas', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('odontogramas');
    }
};
