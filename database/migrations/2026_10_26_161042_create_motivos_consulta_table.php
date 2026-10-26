<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motivos_consulta', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('nombre', 200);
            $table->string('descripcion', 300)->default('');
            $table->boolean('habilitado')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('motivos_consulta', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('motivos_consulta');
    }
};
