<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('nombre', 200);
            $table->string('tipo', 50);
            $table->text('parametros')->nullable();
            $table->string('ruta_archivo', 500)->default('');
            $table->unsignedBigInteger('usuario_id');
            $table->timestamp('fecha_generacion')->useCurrent();
            $table->timestamps();
            $table->index(['usuario_id'], 'reportes_usuario_id_foreign');
            $table->foreign(['usuario_id'], 'reportes_usuario_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes');
    }
};
