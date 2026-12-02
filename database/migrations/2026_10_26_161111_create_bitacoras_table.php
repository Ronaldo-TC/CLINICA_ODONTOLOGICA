<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacoras', function (Blueprint $table): void {

            $table->id();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('ip', 45);
            $table->timestamp('fecha')->useCurrent();
            $table->string('tipo', 20);
            $table->text('datos');
            $table->string('estado', 20)->default('');
            $table->timestamps();
            $table->index(['usuario_id'], 'bitacoras_usuario_id_foreign');
            $table->foreign(['usuario_id'], 'bitacoras_usuario_id_foreign')->references(['id'])->on('usuarios')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacoras');
    }
};
