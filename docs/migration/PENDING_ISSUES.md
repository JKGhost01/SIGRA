# Pendientes y bloqueos de sustitución

La rama sirve para evaluación local. No solicitar despliegue hasta resolver los siguientes puntos y obtener aceptación humana.

1. **Origen y recuperación.** Falta una copia completa autorizada y representativa. El DDL de producción, volumen, índices adicionales, zona horaria, datos huérfanos y política de retención efectiva no están verificados. Falta conversión por lotes reanudable, conciliación de cambios simultáneos y restauración desde respaldo físico.
2. **Identidad.** Los contadores .seq son locales a un host. Ensayar pérdida de archivos, respaldo coordinado, fallo de energía, múltiples servidores y límites numéricos. La prueba de colisión ejercita el helper con mysqli. Confirmar el comportamiento de reintento de la transacción completa en el controlador CI4 ante un duplicado real en mitad de varias escrituras.
3. **Autorización.** Revisar manualmente la política por operación y las transiciones internas. No se han probado todas las revocaciones entre pasos, carreras de propiedad del dispositivo, IP y límites, formularios maliciosos, XSS y SQL. No se añadieron roles ni tablas de identidad. Revisar el alcance de las credenciales locales antes de distribuir el entorno. No se debe ejecutar el prototipo como sistema compartido.
4. **Arquitectura.** El inventario cumple los recuentos. La separación semántica aún requiere revisión por archivo. Persisten servicios de aplicación, comandos y adaptadores compartidos del diseño anterior. No confundir el auditor estructural con aprobación de todas las reglas de negocio.
5. **Integraciones.** Los seis catálogos públicos (SGC, USGS, EMSC, GeoNet, GEOFON e INGV) ya se consultaron desde el entorno local y sus resultados se persistieron en la BD aislada. Siguen pendientes dispositivos físicos y versiones antiguas, FCM, fallos/cancelaciones simultáneas en integración amplia y las diferencias con los proveedores configurados en producción. FCM y alerting están desactivados localmente durante la revisión.
6. **Interfaz y operaciones.** Leaflet muestra la geometría de los eventos en el mapa local; no se verificaron visualmente teselas remotas ni Cesium (paquete no instalado). Falta probar actualización offline y rendimiento bajo carga. La sincronización requiere ejecutar `php spark sigra:sync` o su tarea programada; el sondeo GET solo consulta el estado. No se ejecutó db-optimize ni se validaron todas las utilidades auxiliares históricas.
7. **Entorno.** Los árboles de ensayo están en la carpeta temporal. Conservar la rama Git y respaldar los artefactos de prueba si se necesitan antes de limpiar temporales. No copiar el archivo .env ni las credenciales a Git. No usar el árbol legacy como document root.

## Addendum AZYRON MVC Standard v1.1 — 2026-12-16

Estado: implementacion y verificaciones locales completadas en la rama de migracion. El MER aprobado y el DDL objetivo no cambiaron.

- Se retiraron `app/Modules` y `app/Shared`; la aplicacion activa no conserva dependencias `App\\Modules` ni `App\\Shared`.
- Rutas web, API y trabajos CLI entran por controladores de entidad y sus operaciones en `app/Views`; `AzyronAccess` restringe los flujos de trabajo y sus escrituras dependen de `azyronPersist` y del modelo propietario.
- Adaptadores externos, algoritmos, contratos de transporte y componentes visuales reutilizables residen en `app/Libraries` y `app/Templates`. No hay controladores paralelos de negocio ni repositorios funcionales.
- Se mantienen 8 tablas funcionales, 8 modelos, 8 controladores, 8 directorios de vistas, 40 operaciones, 200 archivos y 40 permisos.
- La autenticacion de las API conserva `X-SIGRA-KEY`, Bearer y los tokens de dispositivo existentes. No se agregaron tablas de usuarios ni un proveedor de identidad nuevo.
- Las escrituras GET siguen bloqueadas; las rutas de consulta y sincronizacion publica son de solo lectura. La sincronizacion continua por el comando `php spark sigra:sync`.
- `EntityRecord` y `AzyronAccess` se alinearon con PSR-4; Composer autoload optimizado termina sin advertencias.
- El esquema se verifico localmente: 8 tablas, 122 columnas, 8 PK, 6 FK, 14 CHECK, 46 indices y cero AUTO_INCREMENT.

El piloto queda servido solo localmente para revision manual. La base usada es `sigra_azyron_test` en 127.0.0.1; FCM esta desactivado. No se uso la base de origen, credenciales de produccion, notificaciones reales ni despliegue.

Detalles de pruebas, limites pendientes y pasos manuales: ver `TEST_RESULTS.md`, `ARCHITECTURE_COMPLIANCE.md` y `PENDING_ISSUES.md`.

## Pendientes v1.1

- Revision manual del usuario del piloto local antes de cualquier sustitucion.
- El repositorio Android público `JKGhost01/SIGRA_MOBILE` existe y el contrato v1 pasó pruebas HTTP locales, pero GitHub no muestra un APK en Releases y no se instaló la app en emulador/teléfono contra este worktree. Validar la app, claves, sensores, permisos, ubicación y polling antes de publicar.
- Comparar MariaDB/MySQL de produccion y sus modos/collations una vez identificado el motor. El DDL fue verificado en MariaDB 10.4.32 local.
- La ingesta real de los seis catálogos públicos se probó en el entorno local aislado (ver `LOCAL_FUNCTIONAL_VERIFICATION.md`); permanecen pendientes la operación con los endpoints exactos del entorno de producción y la integración física de sensores.
- La rama queda local y sin push. Produccion, reemplazo del sistema y migracion de datos de origen quedan expresamente fuera del alcance autorizado.

- Confirmar manualmente el modo Cesium con el paquete local disponible. El modo Leaflet y los controles/cartografia se probaron; no se llamaron tiles o servicios de mapa reales desde la prueba visual.
- La entrega FCM real no se probo, por la restriccion de no enviar notificaciones y `red.fcmEnabled=false`; solo polling y persistencia local fueron verificados.

## Actualización de verificación local — 2026-12-16

Se superó el bloqueo de conectividad de feeds en la copia aislada: las seis fuentes públicas respondieron y los eventos quedaron en `sigra_azyron_test`. El problema original era la combinación de fuentes desactivadas/fixture seleccionado y un bundle CA no configurado para PHP. Se configuró Leaflet para las pruebas locales porque Cesium no está instalado. No se enviaron notificaciones; FCM y alerting siguen desactivados localmente.

Continúan pendientes Cesium real, teselas cartográficas en navegador, prueba del cliente Android en emulador/teléfono, FCM, pruebas de carga, integración física de sensores y revisión humana. La prueba de los feeds no acredita motor de producción ni autoriza la migración de datos o despliegue.