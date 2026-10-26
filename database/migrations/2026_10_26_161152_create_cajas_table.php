<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->integer('recibo');
            $table->integer('monto');
            $table->decimal('costo_total', 10, 2)->default('0.00');
            $table->decimal('cancelado', 10, 2)->default('0.00');
            $table->boolean('habilitada')->default(true);
            $table->string('descripcion', 100)->nullable();
            $table->integer('ci')->default(0);
            $table->string('tipo', 100)->nullable();
            $table->string('tipo_pago', 100)->nullable();
            $table->string('paciente_nombre_completo', 100)->nullable();
            $table->string('grado', 100)->nullable();
            $table->unsignedBigInteger('tratamiento_realizado_id')->nullable();
            $table->unsignedBigInteger('tratamiento_id')->nullable();
            $table->unsignedBigInteger('clinica_id');
            $table->unsignedBigInteger('remision_id')->nullable();
            $table->unsignedBigInteger('usuario_id');
            $table->unsignedBigInteger('paciente_id')->nullable();
            $table->unsignedBigInteger('solicitud_radiologica_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['recibo'], 'cajas_recibo_unique');
            $table->index(['tratamiento_realizado_id'], 'cajas_tratamiento_realizado_id_foreign');
            $table->index(['tratamiento_id'], 'cajas_tratamiento_id_foreign');
            $table->index(['clinica_id'], 'cajas_clinica_id_foreign');
            $table->index(['remision_id'], 'cajas_remision_id_foreign');
            $table->index(['usuario_id'], 'cajas_usuario_id_foreign');
            $table->index(['paciente_id'], 'cajas_paciente_id_foreign');
            $table->index(['solicitud_radiologica_id', 'habilitada'], 'cajas_solicitud_radiologica_habilitada_index');
            $table->foreign(['clinica_id'], 'cajas_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['paciente_id'], 'cajas_paciente_id_foreign')->references(['id'])->on('pacientes')->restrictOnDelete();
            $table->foreign(['remision_id'], 'cajas_remision_id_foreign')->references(['id'])->on('remisiones')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['solicitud_radiologica_id'], 'cajas_solicitud_radiologica_id_foreign')->references(['id'])->on('solicitudes_radiologicas')->restrictOnDelete();
            $table->foreign(['tratamiento_id'], 'cajas_tratamiento_id_foreign')->references(['id'])->on('tratamientos')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['tratamiento_realizado_id'], 'cajas_tratamiento_realizado_id_foreign')->references(['id'])->on('tratamientos_realizados')->restrictOnDelete();
            $table->foreign(['usuario_id'], 'cajas_usuario_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('cajas', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('cajas');
    }
};
