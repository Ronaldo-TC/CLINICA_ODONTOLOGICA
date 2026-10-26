<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tratamientos_realizados', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('historia_clinica_id');
            $table->unsignedBigInteger('tratamiento_id');
            $table->unsignedBigInteger('clinica_id');
            $table->string('pieza_dental', 20)->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->decimal('costo_cobrado', 10, 2)->default('0.00');
            $table->text('observacion')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->unsignedBigInteger('autorizado_por')->nullable();
            $table->timestamp('fecha_autorizacion')->nullable();
            $table->unsignedBigInteger('finalizado_por')->nullable();
            $table->timestamp('fecha_finalizacion')->nullable();
            $table->unsignedBigInteger('culminado_por')->nullable();
            $table->timestamp('fecha_culminacion')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['historia_clinica_id'], 'tratamientos_realizados_historia_clinica_id_foreign');
            $table->index(['tratamiento_id'], 'tratamientos_realizados_tratamiento_id_foreign');
            $table->index(['clinica_id'], 'tratamientos_realizados_clinica_id_foreign');
            $table->index(['autorizado_por'], 'tratamientos_realizados_autorizado_por_foreign');
            $table->index(['finalizado_por'], 'tratamientos_realizados_finalizado_por_foreign');
            $table->index(['culminado_por'], 'tratamientos_realizados_culminado_por_foreign');
            $table->foreign(['autorizado_por'], 'tratamientos_realizados_autorizado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['clinica_id'], 'tratamientos_realizados_clinica_id_foreign')->references(['id'])->on('clinicas')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign(['culminado_por'], 'tratamientos_realizados_culminado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['finalizado_por'], 'tratamientos_realizados_finalizado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['historia_clinica_id'], 'tratamientos_realizados_historia_clinica_id_foreign')->references(['id'])->on('historias_clinicas')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign(['tratamiento_id'], 'tratamientos_realizados_tratamiento_id_foreign')->references(['id'])->on('tratamientos')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('tratamientos_realizados', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('tratamientos_realizados');
    }
};
