<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('esterilizacion_ciclos', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('esterilizacion_id');
            $table->string('equipo', 100);
            $table->string('numero_carga', 100);
            $table->string('protocolo', 200);
            $table->dateTime('inicio');
            $table->dateTime('fin');
            $table->decimal('temperatura', 6, 2);
            $table->decimal('presion', 7, 3);
            $table->decimal('minutos_exposicion', 7, 2);
            $table->json('codigos_material');
            $table->unsignedInteger('version_preparacion');
            $table->json('preparacion');
            $table->unsignedBigInteger('registrado_por');
            $table->string('estado', 30)->default('registrado');
            $table->boolean('control_fisico')->nullable();
            $table->boolean('control_quimico')->nullable();
            $table->string('control_biologico', 20)->default('pendiente');
            $table->text('justificacion_biologico')->nullable();
            $table->text('observaciones')->nullable();
            $table->json('revisiones')->nullable();
            $table->unsignedBigInteger('revisado_por')->nullable();
            $table->timestamp('fecha_revision')->nullable();
            $table->unsignedBigInteger('liberado_por')->nullable();
            $table->timestamp('fecha_liberacion')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['esterilizacion_id'], 'esterilizacion_ciclos_esterilizacion_id_foreign');
            $table->index(['registrado_por'], 'esterilizacion_ciclos_registrado_por_foreign');
            $table->index(['revisado_por'], 'esterilizacion_ciclos_revisado_por_foreign');
            $table->index(['liberado_por'], 'esterilizacion_ciclos_liberado_por_foreign');
            $table->index(['equipo', 'numero_carga'], 'esterilizacion_ciclos_equipo_numero_carga_index');
            $table->foreign(['esterilizacion_id'], 'esterilizacion_ciclos_esterilizacion_id_foreign')->references(['id'])->on('esterilizaciones')->restrictOnDelete();
            $table->foreign(['liberado_por'], 'esterilizacion_ciclos_liberado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['registrado_por'], 'esterilizacion_ciclos_registrado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['revisado_por'], 'esterilizacion_ciclos_revisado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('esterilizacion_ciclos', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('esterilizacion_ciclos');
    }
};
