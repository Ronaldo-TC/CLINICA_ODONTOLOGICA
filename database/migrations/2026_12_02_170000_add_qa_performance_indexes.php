<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'admisiones' => ['qa_admisiones_fecha_idx' => ['deleted_at', 'created_at']],
        'cajas' => ['qa_cajas_fecha_idx' => ['deleted_at', 'created_at']],
        'bitacoras' => ['qa_bitacoras_fecha_idx' => ['fecha', 'id'], 'qa_bitacoras_usuario_fecha_idx' => ['usuario_id', 'fecha', 'id']],
        'sesiones' => ['qa_sesiones_usuario_activa_idx' => ['usuario_id', 'activa']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes): void {
                foreach ($indexes as $name => $columns) {
                    $blueprint->index($columns, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes): void {
                foreach (array_keys($indexes) as $name) {
                    $blueprint->dropIndex($name);
                }
            });
        }
    }
};
