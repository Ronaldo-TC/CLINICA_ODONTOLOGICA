<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->unsignedBigInteger('usuario_id');
            $table->string('tipo', 50);
            $table->string('titulo', 200);
            $table->text('mensaje')->nullable();
            $table->string('url', 500)->nullable();
            $table->boolean('leida')->default(false);
            $table->timestamp('fecha_lectura')->nullable();
            $table->timestamps();
            $table->index(['usuario_id', 'leida'], 'notificaciones_usuario_id_leida_index');
            $table->index(['created_at'], 'notificaciones_created_at_index');
            $table->foreign(['usuario_id'], 'notificaciones_usuario_id_foreign')->references(['id'])->on('usuarios')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
