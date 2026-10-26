<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('paciente_id')->nullable();
            $table->unsignedBigInteger('historia_clinica_id')->nullable();
            $table->unsignedBigInteger('remision_id')->nullable();
            $table->unsignedBigInteger('radiologia_id')->nullable();
            $table->string('nombre_original', 255)->nullable();
            $table->string('nombre_guardado', 255)->nullable();
            $table->string('ruta', 500)->nullable();
            $table->string('extension', 20)->nullable();
            $table->bigInteger('tamano_bytes')->default(0);
            $table->string('tipo', 50)->nullable();
            $table->string('hash', 128)->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->unsignedBigInteger('clinica_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['paciente_id'], 'archivos_paciente_id_foreign');
            $table->index(['historia_clinica_id'], 'archivos_historia_clinica_id_foreign');
            $table->index(['remision_id'], 'archivos_remision_id_foreign');
            $table->index(['radiologia_id'], 'archivos_radiologia_id_foreign');
            $table->index(['usuario_id'], 'archivos_usuario_id_foreign');
            $table->index(['clinica_id'], 'archivos_clinica_id_foreign');
            $table->foreign(['clinica_id'], 'archivos_clinica_id_foreign')->references(['id'])->on('clinicas')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['historia_clinica_id'], 'archivos_historia_clinica_id_foreign')->references(['id'])->on('historias_clinicas')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['paciente_id'], 'archivos_paciente_id_foreign')->references(['id'])->on('pacientes')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['radiologia_id'], 'archivos_radiologia_id_foreign')->references(['id'])->on('radiologias')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['remision_id'], 'archivos_remision_id_foreign')->references(['id'])->on('remisiones')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['usuario_id'], 'archivos_usuario_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('archivos', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('archivos');
    }
};
