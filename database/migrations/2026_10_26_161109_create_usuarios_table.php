<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('ci', 50);
            $table->string('nombre_usuario', 20);
            $table->string('nombre_completo', 200);
            $table->string('descripcion', 300)->default('');
            $table->string('tipo', 20)->default('');
            $table->boolean('habilitado')->default(true);
            $table->boolean('permitir_login')->default(true);
            $table->boolean('multilogin')->default(false);
            $table->string('contrasena', 200)->default('');
            $table->string('ip', 300)->nullable();
            $table->timestamp('ultimo_login')->nullable();
            $table->string('sesion', 100)->default('');
            $table->string('sesion_extra', 100)->default('');
            $table->timestamp('ultimo_logout')->nullable();
            $table->string('ip_permitida', 300)->nullable();
            $table->string('info', 300)->default('');
            $table->string('foto', 300)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['ci'], 'usuarios_ci_unique');
            $table->unique(['nombre_usuario'], 'usuarios_nombre_usuario_unique');
            $table->index(['habilitado'], 'usuarios_habilitado_index');
            $table->index(['tipo'], 'usuarios_tipo_index');
            $table->index(['permitir_login'], 'usuarios_permitir_login_index');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::dropIfExists('usuarios');
    }
};
