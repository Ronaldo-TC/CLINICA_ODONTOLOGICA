<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caja_detalles', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('caja_id');
            $table->unsignedBigInteger('tratamiento_realizado_id')->nullable();
            $table->string('concepto', 255);
            $table->decimal('cantidad', 8, 2)->default('1.00');
            $table->decimal('precio_unitario', 10, 2)->default('0.00');
            $table->decimal('monto', 10, 2)->default('0.00');
            $table->date('fecha')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['caja_id'], 'caja_detalles_caja_id_foreign');
            $table->index(['tratamiento_realizado_id'], 'caja_detalles_tratamiento_realizado_id_foreign');
            $table->foreign(['caja_id'], 'caja_detalles_caja_id_foreign')->references(['id'])->on('cajas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['tratamiento_realizado_id'], 'caja_detalles_tratamiento_realizado_id_foreign')->references(['id'])->on('tratamientos_realizados')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('caja_detalles', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('caja_detalles');
    }
};
