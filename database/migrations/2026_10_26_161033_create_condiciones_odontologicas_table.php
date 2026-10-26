<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('condiciones_odontologicas', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('codigo', 20);
            $table->string('nombre', 100);
            $table->string('color_hex', 7)->default('#FFFFFF');
            $table->string('mesh_3d', 100)->nullable()->comment('nombre mesh Three.js');
            $table->string('icono', 100)->nullable();
            $table->boolean('habilitado')->default(true);
            $table->timestamps();
            $table->unique(['codigo'], 'condiciones_odontologicas_codigo_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('condiciones_odontologicas');
    }
};
