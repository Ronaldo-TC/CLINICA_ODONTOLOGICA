<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autorizaciones', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->unsignedBigInteger('esterilizacion_id');
            $table->unsignedBigInteger('remision_id');
            $table->boolean('estado')->default(false);
            $table->string('descripcion', 200)->default('');
            $table->string('docente', 200)->default('');
            $table->integer('sobre');
            $table->timestamps();
            $table->primary(['esterilizacion_id', 'remision_id']);
            $table->index(['remision_id'], 'autorizaciones_remision_id_foreign');
            $table->foreign(['esterilizacion_id'], 'autorizaciones_esterilizacion_id_foreign')->references(['id'])->on('esterilizaciones')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['remision_id'], 'autorizaciones_remision_id_foreign')->references(['id'])->on('remisiones')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autorizaciones');
    }
};
