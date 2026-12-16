> **Revisión UTIC:** leer primero `DOCS/QA/UTIC-2026-12-004/REMEDIACION.md`. Esta entrega no es un acta de aprobación.

# Clínica Odontológica UPEA

Laravel 13 / Blade. La aplicación principal usa CSS y JavaScript estáticos en `public/`, sin servidor Node.js.

## Actualización de una instalación existente

1. Respalda la base de datos y la carpeta `storage/app`. Conserva tu `.env` y su `APP_KEY` actual; no lo reemplaces con `.env.example`.
2. Copia los archivos de este ZIP sobre una copia del proyecto (o usa una carpeta nueva y copia tu `.env`, `storage/app` y las bibliotecas locales si existen).
3. Ejecuta `composer install` si no tienes `vendor`, `php artisan migrate`, `php artisan optimize:clear`, `php artisan storage:link` si el enlace no existe, y `php artisan serve`.
4. No uses `migrate:fresh`, `--seed` ni `db:seed` sobre la base existente. Los seeders de usuarios se endurecieron según los anexos UTIC.

## Instalación nueva

Requiere PHP compatible con `composer.lock`, Composer, MySQL y las extensiones PHP requeridas por Laravel (PDO MySQL, mbstring, etc.). Copia `.env.example` a `.env`, configura MySQL, ejecuta `composer install`, `php artisan key:generate`, `php artisan migrate`, `php artisan storage:link` y `php artisan serve`. La creación/carga inicial de usuarios se realiza con el procedimiento institucional existente. No se incluyen credenciales reales.

## Correo y recuperación de contraseña

Configura en tu `.env` existente (no compartas credenciales):

```dotenv
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tu_correo@gmail.com
MAIL_PASSWORD="tu_contrasena_de_aplicacion"
MAIL_FROM_ADDRESS="tu_correo@gmail.com"
MAIL_FROM_NAME="Clínica Odontológica UPEA"
```

Gmail requiere una contraseña de aplicación si tu cuenta admite esta opción (verificación en dos pasos); también puedes usar el SMTP institucional. En producción utiliza la URL HTTPS real y `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`. Ejecuta `php artisan optimize:clear` después de modificar `.env`.

En Mi perfil > Correo electrónico y recuperación, guarda un correo único y confirma la contraseña actual. Abre el enlace de verificación, que vence en 60 minutos. Desde el login, utiliza ¿Olvidaste tu contraseña?, ingresa el correo verificado y abre el enlace de restablecimiento. El token vence en 30 minutos, es de un solo uso y al cambiar la contraseña se cierran las sesiones y tokens de la cuenta. Las cuentas sin correo verificado deberán contactar con administración. No se envían contraseñas por correo.

## Recursos frontend sin Node.js en ejecución

- Los módulos normales y las vistas 2D no usan Vite. El layout utiliza `public/css/layout.css`, `public/css/app.css` y `public/js/app.js`.
- El odontograma 3D puede funcionar con la distribución oficial de Three.js 0.186.1 (copiar sus carpetas `build` y `examples/jsm` en `public/vendor/three/`) o con un build generado una sola vez. No se descarga código de CDN automáticamente porque la aplicación maneja información clínica. Si no hay bibliotecas, se conserva el odontograma de admisión 2D y el editor de hallazgos en lista; los datos no se pierden.
- El visor radiológico básico muestra JPG/PNG, zoom, giro, inversión, brillo y contraste. DICOM, mediciones y herramientas avanzadas requieren el build de Cornerstone existente en `public/build`. No se incluyen dependencias de terceros que no estaban en el ZIP original. Para obtener el build completo en un equipo con Node: `node qa/actualizar-dependencias.mjs` (actualización pendiente de acceso a npm), `npm ci` y `npm run build` una sola vez, copiar `public/build` al servidor. Después solo `php artisan serve`.
- Los reportes pueden imprimirse y guardarse como PDF desde el navegador. La descarga PDF binaria del servidor sigue disponible cuando Browsershot/Puppeteer y Chrome están instalados; si no, se presenta la vista imprimible y una advertencia.
- Los recursos fuente de desarrollo se conservan en `resources/`. Si cambias los archivos fuente CSS/JS estáticos, actualiza también la copia correspondiente de `public/` (o edita directamente la versión estática). La hoja `layout.css` es la fuente canónica del layout.

## Testing

Usa una base separada `clinica_odontologica_testing`, nunca la base real. Ejecuta `php artisan test --filter=RecuperacionCuentaTest` y `php artisan test --filter=Odontograma3dTest`. La suite anterior aún contiene pruebas de API que corresponden a rutas desactivadas, y de PDF/DICOM/3D que requieren las dependencias avanzadas. La suite JS es opcional para QA: `node --test tests/*.test.js`.

## Advertencia sobre seeders

Los seeders de usuarios y el CSV de importación ya no incluyen claves predeterminadas; las cuentas nuevas sin clave individual quedan sin permiso de login. No ejecutes seeders sobre la base real. Usa `php artisan clinica:rotar-clave <usuario> --habilitar` cuando corresponda. Consulta `DOCS/QA/UTIC-2026-12-004/REMEDIACION.md`.
