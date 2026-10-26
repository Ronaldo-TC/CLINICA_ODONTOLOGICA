<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('usuario_id');
            $table->string('token', 255);
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('inicio')->useCurrent();
            $table->timestamp('ultimo_acceso')->nullable();
            $table->timestamp('fin')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->unique(['token'], 'sesiones_token_unique');
            $table->index(['usuario_id'], 'sesiones_usuario_id_foreign');
            $table->foreign(['usuario_id'], 'sesiones_usuario_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones');
    }
};
