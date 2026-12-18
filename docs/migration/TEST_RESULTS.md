# Resultados locales · 16 de diciembre de 2026

PHP 8.5.5 CLI, CodeIgniter 4.7.3, MariaDB 10.4.32, Chrome local, Leaflet 1.9.4 y Bootstrap 5.3.3. Las pruebas usaron registros de simulación, claves locales y FCM desactivado.

## Comparación con f164b6e

Se extrajo el código anterior en una carpeta temporal sin el .env original. Los siete programas terminaron con salida 0 en ambas copias. La tabla identifica los cambios de instrumentación.

|Programa PHP bajo tests|Original|Rama local|
|---|---|---|
|Unit/SourceProvenanceTest.php|OK|OK|
|Unit/SensorAlertingTest.php|OK|OK con adaptador de dobles en memoria|
|Unit/CatalogConsolidatorTest.php|OK|OK|
|Unit/AutomaticRefreshTest.php|OK|OK|
|Unit/IngestionTest.php|OK|OK|
|PwaveFusionTest.php|OK|OK|
|ApiRedContractTest.php|OK|OK sobre métodos de destino de las rutas reales|

Dos pruebas fallaron en la primera repetición por la función de persistencia ausente en el entorno de dobles y por la clase antigua ApiRed. La prueba de sensores limita el sustituto a objetos de su archivo de dobles. La prueba de contratos comprueba los ocho destinos bajo ambos prefijos en vez de exigir el controlador anterior. Las verificaciones con base y HTTP son independientes.

## Ejecuciones adicionales

|Comando desde la rama|Resultado observado|
|---|---|
|php spark architecture:audit|Salida 0. Totales físicos, reglas estructurales y matriz verificados.|
|php tests/Azyron/lint.php|433 PHP analizados por TOKEN_PARSE en app y tests/Azyron.|
|php tests/Unit/ArchitectureTest.php|91 archivos modulares. Corregido el separador de rutas de Windows.|
|php tests/Azyron/schema.php|Rechazos de ID inválido, NULL, duplicados, seis FK y eliminación restringida. Reintento de PK real, límite simulado, rollback y secuencia 6 × 25 con siguiente valor 251. Se corrigió el uso de un legacy_id fijo que colisionaba al repetir con datos.|
|php tests/Azyron/models.php|Carga de ocho modelos, composición, detalle, listado y detección con rollback.|
|php tests/Azyron/roundtrip.php|Nueve filas y seis referencias, reconstrucción, restauración y rollback. Una comparación inicial detectó un número restaurado como cadena. Se corrigió conservando el tipo del origen.|
|php tests/Azyron/readOnly.php|CHECKSUM TABLE EXTENDED estable en ocho tablas tras siete GET, denegación de los 40 permisos internos sin contexto y rechazo de entradas falsas.|
|node tests/Azyron/http.js|200, 303, 401, 403, 404 y 422 según recorrido. Catálogo, panel, GET de sondeo, formulario, rechazo sin CSRF, envío con consentimiento y rechazo de repetición. Token, rotación, estado, detección repetida y baja. Acceso directo a procesador rechazado.|
|node tests/Azyron/alerts.js|Registro sintético, ingesta doble, una entrega poll por par, db_id numérico, cancelación CLI y decisión conservada.|
|node tests/Azyron/contracts.js|16 comparaciones contra el servidor temporal original en 18742, ya detenido. Coincidieron estado, Content-Type, X-API-Version y estructura de la respuesta, usando el primer elemento para tipos de listas. Detalle del evento sintético igual al normalizar el puerto.|
|php spark red:estado y php spark red:limpiar|Ejecutados en el destino aislado. Cero eliminaciones observadas.|
|php tools/azyron-sync.php --once|Control de intervalo y ejecución independiente del navegador comprobados con simulación.|

Los ensayos web requieren el servidor de 18741. El de comparación adicional requiere el original en 18742 configurado solo sobre sigra_source_test con la misma clave sintética y evento SGC-LOCAL-TEST. Las pruebas HTTP crean registros y están sujetas a límites de frecuencia. Para medir checksums no intercalar otros escritores.

## Mapas

Pasaron los programas Node test-map-initial-view, test-map-filters, test-map-hazard, test-map-coordinates y test-map-responsive bajo tools. Once combinaciones de tamaño e idioma de Leaflet. La prueba de límites comparaba medidas tomadas con zoom 5 contra un mundo de zoom 2. Se fijó el zoom antes de medir. Las capturas de prueba usan el directorio temporal del sistema. tests/Azyron/browser.js cargó la página local con Chrome, bloqueó solicitudes externas y confirmó Leaflet 1.9.4 y marcadores.

Para repetir configurar CHROME_PATH y los archivos LEAFLET_JS, LEAFLET_CSS, BOOTSTRAP_JS y BOOTSTRAP_CSS desde tools/node_modules. No se ensayó Cesium real, entrega remota, teléfono físico ni la totalidad de escenarios de permisos. Ver [pendientes](PENDING_ISSUES.md).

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

## Ejecucion verificable v1.1 — 2026-12-16

Comprobaciones ejecutadas en `sigra_azyron_test` y en Chrome/PHP locales:

- `php tests/Azyron/lint.php`: 376 archivos PHP activos parsean.
- `php spark architecture:audit`: PASS; 122/46/6/14 columnas/indices/FK/CHECK, ocho entidades, 40 permisos y estructura MVC exacta. El auditor ahora falla si aparecen `app/Modules`, `app/Shared` o referencias a esos namespaces.
- `tests/Azyron/schema.php`: formatos, nulabilidad, unicidad, FK, PK y reintento de colision.
- `tests/Azyron/roundtrip.php`: 8 tablas, nueve filas sinteticas, seis relaciones, ida/vuelta de datos y restauracion/rollback.
- `tests/Azyron/readOnly.php`: huellas estables en tablas, siete GET sin escritura, permisos cerrados sin contexto y rechazo de despacho CLI no confiable.
- `tests/Azyron/models.php`: ocho modelos, catalogo y persistencia de detecciones.
- Prueba concurrente de `legacy_id`: seis procesos por 25 reservas y reinicio persistente.
- `bash tools/test-architecture.sh`: PASS; unidades de algoritmo/fuentes, validacion y consentimiento de reportes, contrato API, mapa/PWA y presentacion legal.
- `tests/Azyron/http.js`: PASS; rutas, acceso directo, GET de escritura bloqueado, autenticacion, CSRF, reportes y API de red.
- `tests/Azyron/contracts.js`: PASS; forma y estados HTTP equivalentes al branch piloto en las rutas API versionadas/no versionadas.
- `tests/Azyron/alerts.js`: PASS; sincronizacion sintetica, deteccion/alerta, entrega por polling, cancelacion CLI y decision conservada.
- `tests/Azyron/browser.js`: PASS; mapa Leaflet local y cinco marcadores.
- `tools/test-map-responsive.js`: PASS en Chrome; 11 combinaciones Leaflet movil/escritorio, ingles/espanol. Los modos adicionales se incluyen segun `CESIUM_DIR`.

La carga de sincronizacion utilizo exclusivamente el fixture local. `red.fcmEnabled=false`; no se entregaron mensajes externos. Los registros sintenticos permanecen unicamente en la BD objetivo desechable.

No se ejecutaron pruebas Android nativas con el cliente publicado ni una comparacion contra el motor de produccion, que aun no se conoce. La equivalencia HTTP comprueba forma y estado de API, no comportamiento con proveedor real. La autorizacion no cubre produccion.

### Limites de cobertura confirmadas

La prueba visual/responsive usa Leaflet en once combinaciones de pantalla/idioma. El algoritmo de mapa 2D/3D y la configuracion se cubrieron de forma estatica, pero no se ejecuto un globo Cesium real porque no hay un paquete local CESIUM_DIR configurado. FCM permanecio desactivado: se verifico la entrega de alerta por polling y la cancelacion; no se envio ni se simulo una notificacion push a un servicio externo. Los adaptadores de proveedores se probaron con respuestas/fixtures controlados, no con credenciales ni endpoints reales.

## Addendum: verificación con catálogos reales (2026-12-16)

Se comprobó la lectura de los seis proveedores públicos en local, persistiendo exclusivamente en `sigra_azyron_test`. Después de configurar un bundle CA local sin relajar TLS, `php spark sigra:sync` terminó con salida 0; el API de salud respondió `ok`, `/sismos` devolvió HTTP 200 en Leaflet con 1.573 eventos iniciales y `/api/sismos/recent` devolvió 300 registros. El sondeo `/sismos/sync` reportó conteos exitosos de SGC/USGS/EMSC/GeoNet/GEOFON/INGV sin errores.

Regresión tras el ajuste de transporte: `php tests/Unit/FeedTransportTest.php`, `php tests/Unit/ProviderHeadersTest.php`, `php tests/Unit/ProviderNormalizationTest.php` y `php spark architecture:audit` pasaron. FCM y `red.alertingEnabled` quedaron apagados en el `.env` local durante y después de esta prueba. No se probaron Cesium, teselas remotas, dispositivos móviles ni entrega externa. Detalle reproducible: `LOCAL_FUNCTIONAL_VERIFICATION.md`.
La comprobación de mapa en Chromium headless encontró el contenedor Leaflet y 1.573 geometrías de eventos renderizadas, sin excepciones JavaScript. Se bloquearon deliberadamente los hosts externos; las teselas reales quedan pendientes.
## Addendum: compatibilidad móvil backend

`node tests/Azyron/http.js` pasó contra el servidor local: rutas `/api/red/*` y `/api/v1/red/*`, auth, registro/token, estado, detección, rotación y baja. `php tests/ApiRedContractTest.php` y `php tests/Unit/MobileReleaseTest.php` también pasaron. El repo Android independiente existe, pero su endpoint Releases devolvió lista vacía; no se probó APK en dispositivo. Ver `MOBILE_DESARROLLO.md` y `LOCAL_FUNCTIONAL_VERIFICATION.md`.
## SIGRA · Transporte HTTP y análisis estático · 2026-12-18

Rama migration/azyron-mvc-v1, base 1860692, Windows y PHP 8.5.5. La ejecución [50335071121](https://github.com/JKGhost01/SIGRA/actions/runs/50335071121) falló en FeedTransportTest al construir Config\App sin service(). Reproducción local confirmada. La prueba ahora carga system/Test/bootstrap.php y sustituye la política de caché predeterminada de Response. PHPStan usa ese mismo arranque porque SIGRA incluye el framework en system/.

ProviderHeadersTest reprodujo un fallo adicional con Cache-Control repetido. CiFeedTransport usa ResponseInterface::header(), combina directivas, conserva la espera máxima de Retry-After y descarta validadores ambiguos.

- PASS local con composer test (18 scripts PHP y 4 de Node), composer analyse -- --no-progress, php tests/Azyron/lint.php (376 archivos) y git diff --check.
- PENDIENTE en Windows el control tools/check-git.py por falta de intérprete python3. El último flujo remoto superó ese control antes del fallo.
- BLOQUEO por inspección de la etapa MariaDB. php-lint.yml crea sigra_ci_test, MigrateTestDatabase.php permite únicamente sigra_source_test y tests/Azyron/bootstrap.php fija sigra_azyron_test. tools/test-mysql-architecture.py invoca tres archivos ausentes en tests/Integration (RepositoriesTest.php, HistoryPaginationTest.php y AlertAtomicityTest.php). Acordar la validación de origen y destino aislados y recuperar cobertura equivalente antes de modificar esa fase. No se ejecutó integración de BD ni se cambió el MER.
- Cambios locales sin commit, push ni despliegue. Falta verificación en PHP 8.2 de CI.

## SIGRA · Integración MariaDB y CGI · 2026-12-18

Rama `migration/azyron-mvc-v1`, base `1860692`. Se reprodujo el fallo del ejecutor antiguo con `sigra_ci_test`. El migrador rechazó ese nombre antes de crear tablas. El flujo actualizado prepara dos esquemas vacíos en una instancia de pruebas, con una cuenta temporal limitada a ellos. [Procedimiento local](../PRUEBAS_WEB.md#integración-con-mariadb-aislada).

Se recuperaron las pruebas de persistencia, paginación de 525 eventos y atomicidad de alertas con modelos centralizados y comandos reales. El arranque de CGI y CLI de integración excluye el archivo .env y aísla cachés, sesiones y secuencias. Las pruebas de rutas se ejecutan sin conexión. El puerto local predeterminado sigue siendo 3306 y solo cambia mediante SIGRA_LOCAL_PORT. Los scripts de integración requieren el entorno que configura el ejecutor.

### Resultados locales

Windows, MariaDB 10.4.32 en instancia temporal separada, PHP CLI y CGI 8.2.12, Python 3.13.17. Se usaron datos sintéticos, fuentes simuladas y FCM desactivado.

| Control | Evidencia |
|---|---|
| Preparación y guardas | PASS. Se rechazaron sigra_ci_test, usuario root, puerto inválido, origen ocupado y destino ocupado. Con destino ocupado se comprobó que el origen seguía sin tablas. |
| Migraciones y auditoría | PASS. Seis migraciones y reparación USGS con rollback en origen. DDL aprobado en destino. architecture:audit verificó 8 entidades, 40 permisos, 122 columnas, 46 índices, 6 FK y 14 CHECK. |
| Integridad y datos | PASS. Colisiones de PK, UNIQUE, rollback, 6 procesos con 25 reservas cada uno, 9 filas sintéticas de ida y vuelta y las seis referencias. En PHP 8.2 se reprodujo un error al iterar los metadatos durante los rechazos de FK. Al leer los metadatos antes de los UPDATE se comprobaron las seis restricciones. |
| Modelos y alertas | PASS. Se verificaron consolidación, paginación, idempotencia, fallo de auditoría sin entrega, recuperación, una entrega por consulta y cancelación auditada. La limpieza de los tres lotes sintéticos se verificó tras detectar que quedaban registros al terminar. |
| CGI | PASS. 35 peticiones por raíz, 70 en total con MariaDB. GET de sincronización con caché fría y vencida, checksums de las ocho tablas, autenticación, rotación y revocación, detección duplicada entre versiones, CSRF, consentimiento y rechazo de reenvío. Otros 60 casos de API y 11 de formulario con la BD inaccesible. |
| Regresión | PASS. composer validate --strict, composer test, composer analyse, lint de PHP modificado, sintaxis Python, tools/check-git.py y git diff --check. El YAML se analizó y bash -n validó los nueve bloques de ejecución. |

Se verificó que no quedaban filas de prueba en las tablas funcionales. La instancia temporal se detuvo y se retiraron sus datos. Sin cambio de MER, migraciones del proyecto ni producción. No se hizo commit, push ni despliegue. Pendiente GitHub Actions en Ubuntu con la versión de MariaDB del runner y revisión humana.
