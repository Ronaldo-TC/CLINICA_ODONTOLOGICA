<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_entregas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('insumo_solicitado_id')->constrained('insumos_solicitados')->cascadeOnDelete();
            $table->foreignId('insumo_solicitado_detalle_id')->constrained('insumos_solicitados_detalle')->cascadeOnDelete();
            $table->foreignId('insumo_id')->constrained('insumos')->restrictOnDelete();
            $table->foreignId('tratamiento_realizado_id')->nullable()->constrained('tratamientos_realizados')->nullOnDelete();
            $table->foreignId('sesion_atencion_id')->nullable()->constrained('sesiones_atencion')->nullOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->decimal('cantidad', 10, 2);
            $table->decimal('costo_unitario', 10, 2)->default(0);
            $table->timestamp('fecha_entrega')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insumos_entregas');
    }
};
