<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sesiones_atencion', function (Blueprint $table): void {
            $table->foreignId('historia_clinica_id')
                ->nullable()
                ->after('id')
                ->constrained('historias_clinicas')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        DB::table('sesiones_atencion')
            ->select(['id', 'tratamiento_realizado_id'])
            ->orderBy('id')
            ->chunkById(500, function ($sesiones): void {
                $historias = DB::table('tratamientos_realizados')
                    ->whereIn('id', $sesiones->pluck('tratamiento_realizado_id')->filter())
                    ->pluck('historia_clinica_id', 'id');

                foreach ($sesiones as $sesion) {
                    $historiaId = $historias->get($sesion->tratamiento_realizado_id);

                    if ($historiaId !== null) {
                        DB::table('sesiones_atencion')
                            ->where('id', $sesion->id)
                            ->update(['historia_clinica_id' => $historiaId]);
                    }
                }
            });

        Schema::table('sesiones_atencion', function (Blueprint $table): void {
            $table->unsignedBigInteger('tratamiento_realizado_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sesiones_atencion', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('historia_clinica_id');
        });

        if (! DB::table('sesiones_atencion')->whereNull('tratamiento_realizado_id')->exists()) {
            Schema::table('sesiones_atencion', function (Blueprint $table): void {
                $table->unsignedBigInteger('tratamiento_realizado_id')->nullable(false)->change();
            });
        }
    }
};
