<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CatalogosClinicosSeeder extends Seeder
{
    public function run(): void
    {
        $resultado = app(ExcelDataSeeder::class)->importarCatalogosClinicos();

        $this->command?->info(sprintf(
            'Catalogo clinico importado: %d clinicas, %d tratamientos, %d tipos, %d insumos, %d relaciones y %d registros legacy depurados.',
            $resultado['clinicas'],
            $resultado['tratamientos'],
            $resultado['tipos_insumo'],
            $resultado['insumos'],
            $resultado['relaciones'],
            $resultado['depurados'],
        ));
    }
}
