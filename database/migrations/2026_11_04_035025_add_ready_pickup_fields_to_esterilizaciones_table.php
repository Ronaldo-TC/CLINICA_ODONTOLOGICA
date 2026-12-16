<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('esterilizaciones', function (Blueprint $table): void {
            $table->timestamp('fecha_lista_recojo')->nullable()->after('observacion_recepcion');
            $table->foreignId('lista_por')->nullable()->after('fecha_lista_recojo')
                ->constrained('usuarios')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('esterilizaciones', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('lista_por');
            $table->dropColumn('fecha_lista_recojo');
        });
    }
};
