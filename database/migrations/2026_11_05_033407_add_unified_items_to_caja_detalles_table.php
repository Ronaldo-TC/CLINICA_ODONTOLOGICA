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
        Schema::table('caja_detalles', function (Blueprint $table) {
            $table->foreignId('solicitud_radiologica_id')
                ->nullable()
                ->after('tratamiento_realizado_id')
                ->constrained('solicitudes_radiologicas')
                ->restrictOnDelete();
            $table->foreignId('clinica_id')
                ->nullable()
                ->after('solicitud_radiologica_id')
                ->constrained('clinicas')
                ->nullOnDelete();
            $table->decimal('pagado', 10, 2)->default(0)->after('monto');

            $table->index(['solicitud_radiologica_id', 'deleted_at'], 'caja_detalles_radiologia_deleted_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('caja_detalles', function (Blueprint $table) {
            $table->dropIndex('caja_detalles_radiologia_deleted_index');
            $table->dropConstrainedForeignId('clinica_id');
            $table->dropConstrainedForeignId('solicitud_radiologica_id');
            $table->dropColumn('pagado');
        });
    }
};
