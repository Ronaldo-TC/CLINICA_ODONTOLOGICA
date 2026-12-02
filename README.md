# Clínica Odontológica UTIC

Sistema web para la gestión de una clínica odontológica, desarrollado con Laravel y Blade. La instalación utiliza PHP, Composer y Artisan. No requiere Node.js ni npm porque el paquete de entrega incluye los recursos web precompilados en `public/build`.

## Requisitos

- PHP 8.3 o superior dentro de la rama 8.x.
- Composer 2.
- MySQL con la extensión `pdo_mysql`, o SQLite con `pdo_sqlite`.
- Laragon, Apache/Nginx o el servidor local de Artisan.
- El directorio `public/build` completo, incluido en el paquete de instalación.

Composer comprobará las demás extensiones PHP necesarias al instalar las dependencias.

## Instalación local en Windows

1. Copie o descomprima el proyecto en la carpeta de sitios de Laragon.
2. Abra PowerShell en la raíz del proyecto.
3. Ejecute:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

4. Configure en `.env` la conexión MySQL o SQLite. Para MySQL, revise al menos `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`.
5. Complete la instalación:

```powershell
php artisan migrate --seed
php artisan storage:link
php artisan optimize:clear
```

> **Importante:** no use `php artisan migrate:fresh` ni `migrate:fresh --seed` sobre una base de datos que deba conservar. Esos comandos eliminan todas las tablas.

## Iniciar el sistema

Desde la raíz del proyecto:

```powershell
php artisan serve
```

Abra en el navegador la dirección indicada por Artisan. Con Laragon también puede utilizar el dominio local configurado para la carpeta del proyecto.

## Recursos web

No ejecute `npm install`, `npm ci` ni `npm run build`. La instalación utiliza los archivos precompilados entregados en `public/build`. Si falta `public/build/manifest.json`, solicite nuevamente el paquete completo del sistema.

## Generación de PDF

Use las vistas imprimibles del sistema y la opción **Imprimir / Guardar como PDF** del navegador. No se requiere npm para este procedimiento.

## Comprobaciones útiles

```powershell
php artisan migrate:status
php artisan test --configuration=phpunit.mysql.xml
php artisan serve
```

Antes de ejecutar pruebas, confirme que la configuración apunta a una base de datos de pruebas y no a información de producción.
