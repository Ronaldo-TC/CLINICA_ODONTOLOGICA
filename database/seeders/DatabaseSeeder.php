<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'staging'])) {
            throw new \RuntimeException('DatabaseSeeder no está permitido en producción. Use seeders de catálogos autorizados o la restauración de datos.');
        }
        $this->call([
            // 1. Catálogos base (sin dependencias).
            RolesSeeder::class,
            PermissionsSeeder::class,
            MotivosConsultaSeeder::class,

            // 2. Datos institucionales importados desde database/excel.
            ExcelDataSeeder::class,

            // 3. Permisos asignados a los roles.
            RoleHasPermissionsSeeder::class,
            FlujoClinicoPermissionsSeeder::class,
            SolicitudesInsumosPermissionsSeeder::class,
            JefaturaClinicasPermissionsSeeder::class,
            EsterilizacionPermissionsSeeder::class,
            CondicionesOdontologicasSeeder::class,
        ]);
    }
}
