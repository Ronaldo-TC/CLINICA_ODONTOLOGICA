# Remediación técnica — RELEASE-2026-12-004

**Base:** Clinica_Odontologica_UPEA_Actualizado.zip (entrega anterior). No se dispone del commit Git exacto 1ab51c6 ni del servidor UTIC. Esta es una nueva propuesta de release, no un acta de conformidad ni un cierre oficial de incidencias. No se accedió a la base de datos real.

## Matriz de hallazgos (Anexo D)

| # | Hallazgo | Intervención y estado |
|---|---|---|
| 1 | APP_KEY versionada | Ya estaba vacía en el ZIP base. Se mantiene así. Rotar la clave expuesta en el entorno afectado, evaluar antes los datos cifrados y revocar sesiones; pendiente operativo. |
| 2 | Contraseñas semilla | UsersSeeder no contiene contraseña conocida, bloqueado fuera de local/testing/staging; cuentas nuevas sin clave individual no pueden entrar. DatabaseSeeder e importación de usuarios bloqueados en producción. CSV saneado; rotar todas las contraseñas expuestas de instalaciones previas; pendiente operativo. |
| 3 | Cuenta demo | OdontogramaDemoSeeder no existe en la base recibida. Comando clinica:desactivar-demo deshabilita y revoca sesiones/tokens de la cuenta si existe; conserva referencias clínicas. Pendiente ejecutar en entorno autorizado. |
| 4 | DB_PASSWORD | Vacía en plantilla; middleware rechaza producción con contraseña SQL vacía y comando verifica conexión. Cambiar credenciales reales si fueron expuestas. |
| 5 | adm-zip CVE-2026-102282 | Pendiente de actualizar a 0.6.1 o posterior mediante el script de dependencias. |
| 6 | adm-zip CVE-2026-39244 | Igual que #5. |
| 7 | adm-zip CVE-2026-77301 | Igual que #5. |
| 8 | adm-zip GHSA-8238-w5pm-2374 | Igual que #5. |
| 9 | adm-zip GHSA-rcw4-f5rp-g42v | Igual que #5. |
| 10 | basic-ftp CVE-2026-102990 | Retirado del manifiesto/lockfile al eliminar Puppeteer y herramientas no requeridas. |
| 11 | extract-zip CVE-2026-19693 | Retirado del lockfile. |
| 12 | extract-zip CVE-2026-56876 | Retirado del lockfile. |
| 13 | league/commonmark GHSA-3q6v-r5mr-hxv8 | El ZIP base ya tiene 2.10.4 en composer.lock; la corrección publicada para este aviso es 2.10.2. Confirmar vendor con composer install y auditoría. |
| 14 | source-map-js CVE-2026-93749 | Pendiente de actualizar a 1.2.2 o posterior con el script de dependencias. |
| 15 | ws CVE-2026-140009 | Retirado del lockfile. |
| 16 | APP_DEBUG | false en plantilla y desactivado por configuración de aplicación en producción. |

**Dependencias:** npm regeneró el lockfile de forma offline después de retirar Puppeteer, Tailwind (la hoja CSS no usa sus directivas), concurrently y multiplex. Vite y Three.js/Cornerstone se conservan para compilación avanzada opcional; no se ejecuta npm run dev para usar Laravel. Los seis avisos asociados a adm-zip y source-map-js siguen pendientes en el lockfile: no se modificó manualmente la versión/integridad. El registro npm no fue accesible desde el entorno de edición. No considerar que los avisos han desaparecido hasta repetir el escaneo. No reinstalar Puppeteer sin comprobar sus dependencias transitivas: las cuatro pruebas de navegador que lo necesitan deben ejecutarse en un entorno QA separado y auditado. El PDF directo con Puppeteer es opcional y no viene instalado; se conserva impresión del navegador. Los modelos GLB se conservan. El visor básico y los recursos habituales se sirven desde public; las funciones 3D y DICOM avanzadas requieren sus bibliotecas/build, no incluidos.

Referencias técnicas para resolver dependencias:
- https://github.com/advisories/GHSA-rcw4-f5rp-g42v (adm-zip 0.6.1)
- https://advisories.gitlab.io/npm/adm-zip/GHSA-8238-w5pm-2374/ (adm-zip 0.6.1)
- https://github.com/advisories/GHSA-68fv-2mgg-jv7q (source-map-js 1.2.2)
- https://github.com/advisories/GHSA-3q6v-r5mr-hxv8 (commonmark 2.10.2)

## Actualización sin destruir datos

1. Crear copia de seguridad de la base, almacenamiento clínico, .env y versión anterior del código. Instalar en staging aislado; no copiar archivos de configuración de ejemplo sobre el .env real. Revisar si la APP_KEY anterior fue publicada: preparar una rotación coordinada, restauración/recifrado de datos y cierre de sesiones. No añadir la clave comprometida como APP_PREVIOUS_KEYS sin un análisis específico. No rotar a ciegas una clave que protege datos existentes. Revisar acceso al historial Git y retirar secretos publicados mediante el procedimiento institucional. No copiar datos clínicos a staging sin anonimización.
2. En una instalación nueva generar APP_KEY con `php artisan key:generate` (nunca sobre una existente sin plan); configurar APP_DEBUG=false, DB_PASSWORD segura y usuario SQL con permisos mínimos, APP_URL real; en producción HTTPS, SESSION_SECURE_COOKIE=true. Configurar correo SMTP y respaldo con contraseña independiente (CLINICA_BACKUP_PASSWORD). 
3. `composer install` y `composer audit`. Requiere la versión de PHP y extensiones compatibles con composer.lock; verificar `composer check-platform-reqs`. No usar `--ignore-platform-reqs`.
4. `php artisan migrate --pretend`, revisar, y `php artisan migrate` primero en staging. Se conserva la migración de recuperación de contraseña y revisión odontograma anterior, y se añade 2026_12_02_170000_add_qa_performance_indexes.php. No se cambian migraciones históricas. No ejecutar migrate:fresh ni db:seed en base existente. Los seeders de catálogos autorizados pueden ejecutarse por separado según el procedimiento institucional.
5. `php artisan optimize:clear`, `php artisan clinica:verificar-configuracion`, `php artisan serve` (desarrollo). Para staging/producción usar servidor PHP-FPM apropiado, no el servidor de desarrollo. No es necesario npm run dev.
6. Rotar claves conocidas con `php artisan clinica:rotar-clave admin` (pedirá clave nueva y confirmación sin mostrarla); repetir con todas las cuentas expuestas, no solo admin. `--habilitar` permite activar el login de una cuenta institucional ya habilitada; no asigna roles. Para cuenta demo: `php artisan clinica:desactivar-demo`. El comando revoca tokens y sesiones; confirmar con prueba de login anterior/nueva. El CSV original contenía 895 filas con credenciales: se vaciaron contraseña y campos de sesión, se conservaron las identidades y relaciones institucionales. Tratar las contraseñas previas como comprometidas; coordinar reactivación individual, no usar una clave común. La importación solo crea cuentas nuevas sin permiso de login y conserva cuentas existentes, sus claves, roles y asignaciones. Si se requiere actualizar asignaciones ya existentes, hacerlo por el módulo administrativo autorizado. Para un admin inicial en local/staging puede configurarse CLINICA_SEED_ADMIN_PASSWORD (16–72 bytes) antes de UsersSeeder; no guardar esta variable en el repositorio. Las demás cuentas se activan por comando/administración. No ejecutar seeders en producción para crear credenciales.
7. En un equipo de compilación separado con Node compatible (el codec requiere Node >=24), ejecutar `node qa/actualizar-dependencias.mjs`. El script establece overrides seguros y regenera package-lock con npm, comprueba versión/integridad, restaura manifiesto/lock si falla la resolución y ejecuta npm audit. Si audit no pasa, resolver los demás avisos; no publicar. Luego `npm ci` y `npm run build` si se requieren funciones 3D/DICOM completas. Copiar public/build a staging y confirmar el funcionamiento. Subir package.json y package-lock.json actualizados al repositorio; UTIC debe escanear ese mismo commit. No basta con borrar node_modules.
8. Aplicar cambios mediante commit en repositorio oficial, ejecutar las pruebas y obtener nuevas evidencias firmadas. Los bugs registrados por UTIC deben cerrarse por su proceso de verificación, no por este documento.

## Rendimiento y criterios de los Anexos A, B y C

Base UTIC: 20 VUs, 31 s, 1126 peticiones, 36.3348 req/s, p95 302.704 ms, p99 1103.8 ms, errores 0%. Requiere >=50 req/s (aproximadamente 37.6% más), p95 <=1000 ms, p99 <=2500 ms, errores <=1%, cobertura de escenarios obligatorios 100%, éxito funcional >=95%, críticos 0, altos <=5, bugs críticos 0 y altos <=3. Los umbrales no se modificaron. La capacidad máxima no está demostrada por un solo ensayo de 20 VUs.

Cambios: escritura de último acceso de sesión como máximo una vez por minuto (validación de sesión y autorización en cada petición), evitar carga duplicada del usuario/menú en la misma petición, índices para fechas, bitácora y sesiones, rangos de fechas que permiten utilizar índices. No se cachean permisos ni datos clínicos compartidos. Medir con EXPLAIN y logs antes/después; el beneficio real depende de infraestructura y distribución de rutas. Las rutas raíz /tabla y /buscar-usuarios del Anexo B se interpretaron como alias de especialidades, ya que ambas existen juntas en ese controlador. Tienen exactamente el mismo middleware de permisos que sus rutas canónicas; confirmar esta interpretación con UTIC. No se alteró el rol de QA ni se amplió acceso a información clínica. El orquestador debe tener un usuario de pruebas autorizado, con permisos suficientes y datos sintéticos.

Para QA, el límite de login ampliado solo se habilita con APP_ENV=staging + CLINICA_QA_USER + CLINICA_QA_IP exacta; CLINICA_QA_LOGIN_LIMIT=120 por minuto por defecto, limitado a 300. El resto mantiene 5 por cuenta/IP y 30 por IP, también en producción. No confiar en cabeceras IP de proxies no autorizados. Preferir login único por sesión en carga. No usar claves de producción.

Ejecutar en staging autorizado, con variables de entorno (no guardarlas en repositorio, capturas ni logs):

```bash
export QA_BASE_URL='http://127.0.0.1:8000' # cambiar a staging autorizado
export QA_CONFIRM_STAGING=SI
export CLINICA_ODONTOLOGICA_QA_USER='usuario-qa'
read -rsp 'Clave QA: ' CLINICA_ODONTOLOGICA_QA_PASSWORD; echo
export CLINICA_ODONTOLOGICA_QA_PASSWORD
k6 run --summary-export=qa-carga.json qa/carga-utic.js
QA_MODE=escalones k6 run --summary-export=qa-escalones.json qa/carga-utic.js
unset CLINICA_ODONTOLOGICA_QA_PASSWORD
```

El script valida las nueve rutas obligatorias, sin seguir redirecciones, reutiliza una sesión de pruebas y aplica los umbrales. Es una reproducción propuesta, no el script original de UTIC; comparar de forma oficial con el mismo pipeline y entorno que la evaluación anterior. No interpretar p95/p99 ni RPS del informe antiguo como resultados del código nuevo. Los escalones son 20/30/50 VUs; ampliar gradualmente si procede. Registrar CPU, RAM, SO, DB, versiones, datos sintéticos, modo servidor y logs. Probar escenarios autenticados además del health check. No cambiar los umbrales para aprobar.

## Pruebas y estado

- 263 archivos PHP de código activo y tests: php -l sin errores. Pruebas JavaScript: 72 de 79 resultados aprobados; 7 bloqueados por ausencia de Three.js o Puppeteer. No se contabilizan como éxitos. Los test de navegador no se ejecutaron. Logs en esta carpeta.
- Se agregaron pruebas de alias/permisos, bloqueo del seeder en producción, revocación de cuenta demo y reducción de escrituras de sesión; se actualizó test de importación para verificar que no reescribe claves. Ejecutar `php artisan test --filter=UticQaSecurityTest`, `php artisan test --filter=ExcelDataSeederTest` y suite completa en una base de pruebas exclusivamente. No se ejecutó PHPUnit: falta vendor/autoload.php, Composer, extensiones PDO SQL. No se ejecutaron k6, Trivy ni Gitleaks: herramientas no disponibles. Los tests históricos tienen supuestos de seeders y datos distintos; revisar fallos reales, no suprimirlos.
- Repetir `trivy fs --scanners vuln,secret,misconfig .`, Gitleaks en repositorio (incluido historial) y `composer audit`; escanear también el entorno desplegado. Guardar JSON, commit, SHA-256 y evidencias de UTIC, sin credenciales. No se declara 0 críticas ni <=5 altas en el nuevo escaneo hasta tener evidencia. Aún quedan 6 avisos de los señalados en el lockfile, más hallazgos potenciales nuevos; el gate no se puede aprobar. Rendimiento y cierre de bugs pendientes de evaluación oficial.

## Rollback y limpieza

Se retiraron copias redundantes no autoloaded (`app2`, carpetas duplicadas de seeders/migraciones, `output`, `tmp`) del paquete de entrega, manteniendo código activo y recursos. El ZIP anterior queda intacto como respaldo. No se borraron datos de ninguna instalación. Al desplegar, conservar .env, almacenamiento, base y archivos de usuario. Si el nuevo release falla, volver al commit anterior y restaurar la copia coherente; no deshacer a ciegas las migraciones de recuperación/odontograma ni volver a utilizar claves expuestas. Para revertir exclusivamente la migración de índices, confirmar su posición en el historial antes de rollback; no ejecutar rollback global. Reaplicar las correcciones de seguridad en cualquier versión restaurada. El acta de conformidad y autorización de producción las emite UTIC, no este archivo.
