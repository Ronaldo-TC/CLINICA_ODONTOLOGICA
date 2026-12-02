<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insumo_tratamiento', function (Blueprint $table): void {
            $table->decimal('cantidad', 10, 2)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('insumo_tratamiento')->whereNull('cantidad')->update(['cantidad' => 0]);

        Schema::table('insumo_tratamiento', function (Blueprint $table): void {
            $table->decimal('cantidad', 10, 2)->default(0)->nullable(false)->change();
        });
    }
};
