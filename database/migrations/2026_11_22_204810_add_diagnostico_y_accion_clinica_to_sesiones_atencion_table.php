<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesiones_atencion', function (Blueprint $table): void {
            $table->text('diagnostico')->nullable()->after('descripcion');
            $table->text('accion_clinica')->nullable()->after('diagnostico');
        });
    }

    public function down(): void
    {
        Schema::table('sesiones_atencion', function (Blueprint $table): void {
            $table->dropColumn(['diagnostico', 'accion_clinica']);
        });
    }
};
