<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tratamientos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->decimal('costo', 10, 2)->default(0);
            $table->string('descripcion', 100)->default('');
            $table->boolean('precio_asignado')->default(false);
            $table->foreignId('clinica_id')->constrained('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->timestamps();
        });

        Schema::table('remisiones', function (Blueprint $table): void {
            $table->foreign('tratamiento_propuesto_id')
                ->references('id')
                ->on('tratamientos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('remisiones', function (Blueprint $table): void {
            $table->dropForeign(['tratamiento_propuesto_id']);
        });

        Schema::dropIfExists('tratamientos');
    }
};
