<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('esterilizaciones', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->integer('cantidad_sobres');
            $table->integer('cantidad_paquetes');
            $table->boolean('habilitada')->default(true);
            $table->string('info', 200)->default('');
            $table->string('descripcion', 200)->default('');
            $table->date('fecha_entrega')->nullable();
            $table->time('hora_entrega')->nullable();
            $table->date('fecha_recojo')->nullable();
            $table->time('hora_recojo')->nullable();
            $table->unsignedInteger('sobres_recibidos')->nullable();
            $table->unsignedInteger('paquetes_recibidos')->nullable();
            $table->json('codigos_material')->nullable();
            $table->text('observacion_recepcion')->nullable();
            $table->timestamp('fecha_preparacion')->nullable();
            $table->unsignedBigInteger('preparado_por')->nullable();
            $table->text('observacion_preparacion')->nullable();
            $table->json('preparaciones')->nullable();
            $table->unsignedBigInteger('recogido_por')->nullable();
            $table->unsignedBigInteger('remision_id')->nullable();
            $table->unsignedBigInteger('estudiante_id')->nullable();
            $table->unsignedBigInteger('docente_id')->nullable();
            $table->unsignedBigInteger('clinica_id');
            $table->unsignedBigInteger('usuario_id');
            $table->boolean('autorizado')->default(false);
            $table->timestamp('fecha_autorizacion')->nullable();
            $table->longText('firma_docente')->nullable();
            $table->unsignedBigInteger('recibido_por')->nullable();
            $table->unsignedBigInteger('entregado_por')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['preparado_por'], 'esterilizaciones_preparado_por_foreign');
            $table->index(['recogido_por'], 'esterilizaciones_recogido_por_foreign');
            $table->index(['remision_id'], 'esterilizaciones_remision_id_foreign');
            $table->index(['estudiante_id'], 'esterilizaciones_estudiante_id_foreign');
            $table->index(['docente_id'], 'esterilizaciones_docente_id_foreign');
            $table->index(['clinica_id'], 'esterilizaciones_clinica_id_foreign');
            $table->index(['usuario_id'], 'esterilizaciones_usuario_id_foreign');
            $table->index(['recibido_por'], 'esterilizaciones_recibido_por_foreign');
            $table->index(['entregado_por'], 'esterilizaciones_entregado_por_foreign');
            $table->foreign(['clinica_id'], 'esterilizaciones_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['docente_id'], 'esterilizaciones_docente_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['entregado_por'], 'esterilizaciones_entregado_por_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['estudiante_id'], 'esterilizaciones_estudiante_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign(['preparado_por'], 'esterilizaciones_preparado_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['recibido_por'], 'esterilizaciones_recibido_por_foreign')->references(['id'])->on('usuarios')->nullOnDelete();
            $table->foreign(['recogido_por'], 'esterilizaciones_recogido_por_foreign')->references(['id'])->on('usuarios')->restrictOnDelete();
            $table->foreign(['remision_id'], 'esterilizaciones_remision_id_foreign')->references(['id'])->on('remisiones')->nullOnDelete();
            $table->foreign(['usuario_id'], 'esterilizaciones_usuario_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('esterilizaciones', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('esterilizaciones');
    }
};
