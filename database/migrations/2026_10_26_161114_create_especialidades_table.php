<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('especialidades', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->unsignedBigInteger('usuario_id');
            $table->unsignedBigInteger('clinica_id');
            $table->boolean('habilitado')->default(true);
            $table->integer('rotacion')->default(-1);
            $table->boolean('responsable_admision')->default(false);
            $table->date('fecha_inicio')->nullable();
            $table->timestamps();
            $table->primary(['usuario_id', 'clinica_id']);
            $table->index(['clinica_id'], 'especialidades_clinica_id_foreign');
            $table->foreign(['clinica_id'], 'especialidades_clinica_id_foreign')->references(['id'])->on('clinicas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign(['usuario_id'], 'especialidades_usuario_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('especialidades');
    }
};
