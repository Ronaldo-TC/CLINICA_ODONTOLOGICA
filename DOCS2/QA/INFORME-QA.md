> INFORME HISTÓRICO de la entrega anterior. Para el estado actual consultar `UTIC-2026-12-004/REMEDIACION.md`. Los logs históricos fueron sustituidos por los nuevos.

# Evaluación y actualización QA

Base: CLINICA_ODONTOLOGICA-main (1).zip. Se conserva el alcance de los módulos existentes, rutas API desactivadas, modelos GLB y seeders (20 archivos comprobados byte por byte). Se añadieron migraciones incrementales: correo y tokens de recuperación; revisión de odontogramas. No se ejecutó ninguna operación sobre la base de datos real.

## Cambios principales

- Inicio de sesión limitado por cuenta e IP, manejo de HTTP 429. Rechazo de SHA-256 legado y configuración de bcrypt conservada. La sesión web se valida contra la tabla `sesiones` en producción. Las restricciones IP no se pueden retirar desde el perfil personal.
- Sección de correo único y verificable con confirmación de contraseña actual, envío de enlace firmado, recuperación con token de Laravel de un solo uso (30 minutos), revocación de sesiones y tokens al cambiar la contraseña. Se añadió una prueba de expiración, una de reutilización, una de cuenta no verificada, una de confirmación de correo y una de rate limiting. Falta configurar y probar SMTP real.
- Odontograma: se mantiene `version` clínica y se añadió `revision` de concurrencia. Un guardado con revisión anterior se rechaza con 409. Se corrigió la entrada de JS que cargaba el visor equivocado y se añadió editor de lista sin biblioteca 3D.
- CSS global trasladado a public/css/layout.css, recursos normales estáticos, diseño responsive de seguridad de cuenta, modo oscuro, foco visible, preferencias de movimiento reducido. No se rediseñaron íntegramente todos los módulos clínicos.
- Tres niveles de recursos: estáticos por defecto, Three.js instalado localmente o build opcional. DICOM y descarga PDF binaria conservan dependencias avanzadas; sin ellas hay visor JPG/PNG e impresión del navegador. No se incluyen paquetes externos que faltaban en el ZIP de origen; no se pudieron descargar en este entorno. No se añade CDN de terceros a páginas clínicas.
- Se retiraron credenciales/clave fijas de .env.example. Se configuró un nombre de base separado para testing. No reemplazar la APP_KEY de una instalación existente.
- Los seeders no se tocaron: el riesgo de la contraseña inicial débil persiste si se utilizan en producción. Cambiar las contraseñas reales desde administración o recuperación; no ejecutar seeders sobre la base existente.

## Evidencia ejecutada

- PHP: 435 archivos de código bajo app, app2, bootstrap, config, database, routes y tests analizados con `php -l`: 0 errores sintácticos.
- JavaScript: 79 resultados, 72 aprobados y 7 bloqueos de carga por ausencia de Puppeteer o Three.js. Los 72 casos que se ejecutaron aprobaron. `node --check` en public/js: 0 errores de sintaxis.
- Laravel/PHPUnit: no ejecutado por falta de vendor/autoload.php, Composer y drivers PDO en el entorno. Las nuevas pruebas no deben interpretarse como aprobadas. No se certificó el funcionamiento en navegador, SMTP, migraciones MySQL, concurrencia real ni los permisos de todos los módulos.
- Las pruebas originales de API tienen rutas desactivadas; no se reactivaron sin autorización. Las pruebas de PDF/DICOM/3D necesitan sus bibliotecas.

## Aceptación local recomendada

1. Respaldar la base de datos y archivos clínicos, conservar `.env` y APP_KEY. Ejecutar migraciones únicamente en una copia y verificar que no se pierden registros.
2. Probar login válido, erróneo, deshabilitado y 429; cambiar correo con clave correcta e incorrecta, verificar correo duplicado y enlace vencido, restablecer clave y comprobar que las sesiones previas ya no funcionen.
3. Abrir el mismo odontograma en dos sesiones autorizadas; guardar en una y comprobar que la segunda recibe 409 sin eliminar hallazgos.
4. Revisar módulos administrativos y clínicos en modo claro/oscuro y móvil; probar odontograma 2D/3D, visor y reportes en el equipo real según las dependencias disponibles.
5. Probar correo con una cuenta SMTP de pruebas y luego con el proveedor institucional; comprobar URL del enlace y entrega en spam. No usar `MAIL_MAILER=log` en producción.

Estado: validación estática y regresión JS parcial completadas. Pendiente de aprobación funcional integral en un entorno Laravel real.
