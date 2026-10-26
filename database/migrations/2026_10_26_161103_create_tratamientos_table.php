<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tratamientos', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('nombre', 100);
            $table->decimal('costo', 10, 2)->default('0.00');
            $table->string('descripcion', 100)->default('');
            $table->boolean('precio_asignado')->default(false);
            $table->unsignedBigInteger('clinica_id');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['clinica_id'], 'tratamientos_clinica_id_foreign');
            $table->foreign(['clinica_id'], 'tratamientos_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('tratamientos', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('tratamientos');
    }
};
