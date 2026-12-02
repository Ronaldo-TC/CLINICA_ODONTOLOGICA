<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correlativos', function (Blueprint $table): void {
            $table->string('clave', 100)->primary();
            $table->unsignedBigInteger('valor')->default(0);
            $table->timestamps();
        });

        Schema::table('admisiones', function (Blueprint $table): void {
            $table->unsignedBigInteger('numero_ficha')->nullable()->after('id');
        });

        DB::table('admisiones')->update([
            'numero_ficha' => DB::raw('id'),
        ]);

        Schema::table('admisiones', function (Blueprint $table): void {
            $table->unsignedBigInteger('numero_ficha')->nullable(false)->change();
            $table->unique('numero_ficha', 'admisiones_numero_ficha_unique');
        });

        Schema::table('solicitudes_radiologicas', function (Blueprint $table): void {
            $table->unsignedInteger('numero_estudio_diario')->nullable()->after('id');
            $table->date('fecha_numero_estudio')->nullable()->after('numero_estudio_diario');
            $table->unique(
                ['fecha_numero_estudio', 'numero_estudio_diario'],
                'solicitudes_radiologicas_fecha_numero_unique',
            );
        });

        DB::table('correlativos')->insert([
            [
                'clave' => 'admision',
                'valor' => (int) DB::table('admisiones')->max('numero_ficha'),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'clave' => 'caja-recibo',
                'valor' => max(0, (int) DB::table('cajas')->max('recibo')),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('solicitudes_radiologicas', function (Blueprint $table): void {
            $table->dropUnique('solicitudes_radiologicas_fecha_numero_unique');
            $table->dropColumn(['numero_estudio_diario', 'fecha_numero_estudio']);
        });

        Schema::table('admisiones', function (Blueprint $table): void {
            $table->dropUnique('admisiones_numero_ficha_unique');
            $table->dropColumn('numero_ficha');
        });

        Schema::dropIfExists('correlativos');
    }
};
