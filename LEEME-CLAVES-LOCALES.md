# Variante de desarrollo local (no entregar a producción)

Con APP_ENV=local, los nuevos usuarios de ExcelDataSeeder y UsersSeeder reciben como contraseña su CI almacenado seguido de _2026, mediante Hash::make. Se conservan los estados del CSV y no se restablecen contraseñas de cuentas existentes. En staging y testing se mantiene el mecanismo seguro anterior; en producción se bloquean estos seeders.

DatabaseSeeder importa ExcelDataSeeder, no UsersSeeder. Ejecutar php artisan optimize:clear y php artisan db:seed --class=ExcelDataSeeder si ya están creados los roles, o php artisan db:seed para una instalación local nueva tras migrar. No utilizar migrate:fresh con información existente.

Antes de entregar: volver a la versión segura de ambos seeders, rotar todas las claves previsibles ya almacenadas, revocar sesiones y tokens y repetir auditoría UTIC. Borrar seeders no cambia las claves de la base de datos. No incluir datos reales en instalaciones de prueba sin autorización.

Verificación: sintaxis PHP de los dos archivos modificados. No se ejecutó la importación contra una base de datos.
