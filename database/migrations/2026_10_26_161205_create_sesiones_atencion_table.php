<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones_atencion', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('tratamiento_realizado_id');
            $table->date('fecha')->nullable();
            $table->text('descripcion')->nullable();
            $table->unsignedBigInteger('estudiante_id');
            $table->unsignedBigInteger('docente_id');
            $table->text('observacion_docente')->nullable();
            $table->boolean('autorizado')->default(false);
            $table->unsignedBigInteger('autorizado_por')->nullable();
            $table->timestamp('fecha_autorizacion')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tratamiento_realizado_id'], 'sesiones_atencion_tratamiento_realizado_id_foreign');
            $table->index(['estudiante_id'], 'sesiones_atencion_estudiante_id_foreign');
            $table->index(['docente_id'], 'sesiones_atencion_docente_id_foreign');
            $table->index(['autorizado_por'], 'sesiones_atencion_autorizado_por_foreign');
            $table->foreign(['autorizado_por'], 'sesiones_atencion_autorizado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['docente_id'], 'sesiones_atencion_docente_id_foreign')->references(['id'])->on('usuarios')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign(['estudiante_id'], 'sesiones_atencion_estudiante_id_foreign')->references(['id'])->on('usuarios')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign(['tratamiento_realizado_id'], 'sesiones_atencion_tratamiento_realizado_id_foreign')->references(['id'])->on('tratamientos_realizados')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('sesiones_atencion', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('sesiones_atencion');
    }
};
