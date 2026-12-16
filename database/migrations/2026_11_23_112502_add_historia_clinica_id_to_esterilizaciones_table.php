<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('esterilizaciones', function (Blueprint $table): void {
            $table->foreignId('historia_clinica_id')
                ->nullable()
                ->after('remision_id')
                ->constrained('historias_clinicas')
                ->nullOnDelete();
        });

        DB::statement('UPDATE esterilizaciones SET historia_clinica_id = (SELECT id FROM historias_clinicas WHERE historias_clinicas.remision_id = esterilizaciones.remision_id AND historias_clinicas.deleted_at IS NULL ORDER BY id DESC LIMIT 1) WHERE remision_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('esterilizaciones', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('historia_clinica_id');
        });
    }
};
