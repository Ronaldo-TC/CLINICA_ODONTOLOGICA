<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('esterilizaciones', function (Blueprint $table) {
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
            $table->foreignId('preparado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->text('observacion_preparacion')->nullable();
            $table->json('preparaciones')->nullable();
            $table->foreignId('recogido_por')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('remision_id')->nullable()->constrained('remisiones')->nullOnDelete();
            $table->foreignId('estudiante_id')->nullable()->constrained('usuarios')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('docente_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('clinica_id')->constrained('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
            $table->boolean('autorizado')->default(false);
            $table->timestamp('fecha_autorizacion')->nullable();
            $table->longText('firma_docente')->nullable();
            $table->foreignId('recibido_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('entregado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('esterilizaciones');
    }
};
