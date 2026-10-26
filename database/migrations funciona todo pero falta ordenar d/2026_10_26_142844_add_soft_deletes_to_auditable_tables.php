<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->tables() as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'deleted_at')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables()) as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'deleted_at')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }

    /** @return array<int, string> */
    private function tables(): array
    {
        return [
            'clinicas',
            'pacientes',
            'usuarios',
            'bitacoras',
            'motivos_consulta',
            'admisiones',
            'consentimientos',
            'remisiones',
            'historias_clinicas',
            'tratamientos',
            'insumos_tratamiento',
            'insumos',
            'tratamientos_realizados',
            'sesiones_atencion',
            'cajas',
            'caja_detalles',
            'insumos_solicitados',
            'insumos_tratamiento_usados',
            'insumos_entregas',
            'esterilizaciones',
            'esterilizacion_ciclos',
            'solicitudes_radiologicas',
            'radiologias',
            'archivos',
            'odontogramas',
            'odontograma_hallazgos',
        ];
    }
};
