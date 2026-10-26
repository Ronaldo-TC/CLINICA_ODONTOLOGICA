<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_tratamiento', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('nombre', 100);
            $table->string('descripcion', 100)->default('');
            $table->unsignedBigInteger('clinica_id');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['clinica_id'], 'insumos_tratamiento_clinica_id_foreign');
            $table->foreign(['clinica_id'], 'insumos_tratamiento_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('insumos_tratamiento', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('insumos_tratamiento');
    }
};
