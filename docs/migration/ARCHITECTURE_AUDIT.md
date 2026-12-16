# Auditoría AZYRON MVC Standard v1.0

**Dictamen del 16 de diciembre de 2026 · No conforme.** La organización modular es coherente con el diseño anterior de SIGRA. El protocolo nuevo exige sustituir esa distribución de responsabilidades previa aprobación. No hay autorización para eliminar módulos, cambiar datos o publicar.

## Alcance y límites

Se recorrieron 1106 archivos locales por extensión y nombre, incluidos fuentes ignorados presentes, plantillas, pruebas, dependencias y configuración de compilación. Distribución por raíz {".github":4,"raíz":9,"app":241,"deploy":2,"docs":8,"public":12,"system":650,"tests":42,"tools":108,"vendor":30}. Huella SHA-256 acumulada en orden de recorrido sobre ruta, NUL y contenido UTF-8 68bbc6d5d7a15d1d8a0542f85ba86e4eeffb625a1d7697367f8631e19c88ccbb. Se buscaron patrones y se inspeccionaron flujos seleccionados. No equivale a revisión semántica manual línea a línea. Se excluyeron .git, writable, paquetes dist, secretos .env, registros, binarios y material externo. No se arrancó CI4, no se consultó una BD ni se ejecutaron pruebas. Estado físico y conducta en ejecución pendientes.

## Brechas por sección

|Sección|Evidencia y consecuencia|Tratamiento|
|---|---|---|
|1–2, 12|El diseño anterior organiza seis módulos por dominio. El MER reconstruido aún no está ratificado.|Congelar contratos, comparar DDL local y aprobar antes de migrar.|
|3, 3.1|Seis PK BIGINT autoincrementales, una VARCHAR(24), una batch_id CHAR(32). Ninguna cumple. Sin FK declaradas. sismos y campos en español, tiempos heterogéneos.|Mapeo reversible, conservar claves externas y distinguir tiempo de evento de tiempo de escritura.|
|4–5|Seis clases en app/Models, cinco envoltorios y CitizenReportStore. Persistencia en módulos, sin modelos directos para los dos registros de auditoría.|Separar escritura por propietario.|
|6|Hay 14 archivos de controlador contando BaseController, capas antiguas y HTTP modular. Ninguna clase directa satisface la correspondencia completa.|Despacho aprobado, preservar rutas antiguas y alias v1.|
|7|Hay 22 archivos PHP de vistas y temas contando infraestructura. No hay operaciones completas de cinco archivos en app/Views.|Mantener plantillas comunes y crear los cinco puntos físicos en cada operación aprobada.|
|8|Routing desactiva autoRoute. La raíz usa cierre. CSRF global comentado en Filters, explícito para reportes. GET sync puede escribir. Hay dos entradas web.|Verificar raíz public, separar sondeo e ingesta y revisar filtros por método.|
|9|ApiAuthentication distingue catálogo y red. Una clave vacía permite acceso fuera de producción. No se acredita matriz por entidad, objeto y operación ni doble control.|Probar con claves locales explícitas. Acordar alcance público, dispositivo y CLI sin inventar usuarios o sucursales.|
|10|Shared, Services y Libraries ya reutilizan lógica. Los repositorios y servicios de negocio no encajan en el objetivo.|Aprobar reutilización de utilidades antes de retirar dependencias.|
|11|ArchitectureTest, test-architecture.sh y pruebas de integración existentes cubren aspectos del diseño anterior. Sin evidencia de un auditor completo AZYRON.|Preparar auditor local en fase posterior. No hay PASS funcional.|

## Evidencias prioritarias

1. SeismicCatalog/Infrastructure/Persistence/SismoModel.php, alrededor de 367–371, modifica citizen_reports al reagrupar alias. Trasladar la coordinación a procesor y conservar la atomicidad del recuento. CitizenReportStore también delega updateCounts en el catálogo.
2. CatalogPollingController::index llama catalogRefresh, que puede ejecutar la misma sincronización que SigraSync. La sustitución necesita un disparador independiente probado incluso en hosting sin cron. Language::change emite cookie por GET, revisar el alcance de la regla de lectura.
3. CitizenReportController::store recoge contexto, construye el comando y gestiona errores. SensorNetworkController API y SeismicEventsController despachan acciones fuera de las cinco. Conservar códigos, validaciones y serialización al redistribuirlas.
4. CiDetectionRepository escribe cluster_id directamente. CiAlertDecisionLog y CiIngestionAuditRepository insertan en tablas sin modelo propio. AlertingService centraliza transacciones y decisiones. Migrar estas garantías juntas.
5. Views/layouts/main.php obtiene petición e idioma. Preparar contexto en index. No inferir vulnerabilidades de escape por coincidencias textuales. Verificar salida HTML, JSON en scripts y URL con pruebas.

## Matriz por archivo

C significa controlador sin ciclo completo AZYRON, B infraestructura base, M modelo de compatibilidad sin nombre objetivo, P persistencia fuera de Models, V presentación fuera del ciclo y T plantilla o infraestructura a clasificar. Las líneas señalan llamadas candidatas a datos, petición, servicio o respuesta. Un guion significa ausencia de coincidencia directa, sin certificar el comportamiento heredado.

|Ruta|Clase de revisión|Métodos públicos declarados|Líneas|
|---|---|---|---|
|`app/Controllers/ApiRed.php`|C|—|—|
|`app/Controllers/BaseController.php`|B|initController|43|
|`app/Controllers/Home.php`|C|index|9|
|`app/Controllers/Language.php`|C|change|—|
|`app/Controllers/Red.php`|C|—|—|
|`app/Controllers/Sismos.php`|C|list, historico, globales, create, sync, apiHealth, apiRecent, apiUltimo, apiAlertas, acerca, privacidad, cookies, terminos, detalle, edit, delete, apiDetalle|—|
|`app/Models/CitizenReportStore.php`|M|sgcEvents, updateCounts|—|
|`app/Models/RedAlertModel.php`|M|—|—|
|`app/Models/RedDeliveryModel.php`|M|—|—|
|`app/Models/RedDetectionModel.php`|M|—|—|
|`app/Models/RedDeviceModel.php`|M|—|—|
|`app/Models/SismoModel.php`|M|—|—|
|`app/Modules/Alerting/Infrastructure/Persistence/CiAlertDecisionLog.php`|P|__construct, record|12|
|`app/Modules/Alerting/Infrastructure/Persistence/CiAlertRepository.php`|P|__construct, buscarPorUuid, activas, buscarPorSource, recienteCercana, insert, find, update, countActive, expirarVencidas|19, 26|
|`app/Modules/Alerting/Infrastructure/Persistence/CiAlertStatisticsReader.php`|P|__construct, summary|13, 14, 15|
|`app/Modules/Alerting/Infrastructure/Persistence/CiDeliveryRepository.php`|P|__construct, marcarVistas, findDelivery, insert, update|16, 21|
|`app/Modules/Alerting/Infrastructure/Persistence/RedAlertModel.php`|P|activas, buscarPorUuid, buscarPorSource, recienteCercana, expirarVencidas, distanciaKm|100|
|`app/Modules/Alerting/Infrastructure/Persistence/RedDeliveryModel.php`|P|paraDispositivo, marcarVistas|52|
|`app/Modules/CitizenReports/Http/Controllers/CitizenReportController.php`|C|index, store|24, 27, 35, 37, 42, 50|
|`app/Modules/CitizenReports/Infrastructure/Persistence/CiCitizenReportRepository.php`|P|__construct, transaction, canSubmit, insert, recentReports, updateReports, expireAndPurge|19, 21, 24, 25, 28, 31, 38, 48, 54, 60, 65, 66, 67|
|`app/Modules/CitizenReports/Presentation/Views/reports/create/form.php`|V|—|116|
|`app/Modules/SeismicCatalog/Http/Controllers/Api/V1/SeismicEventsController.php`|C|recent, detail, latest, alerts|20, 34, 46|
|`app/Modules/SeismicCatalog/Http/Controllers/Web/CatalogPollingController.php`|C|index|14, 21, 40|
|`app/Modules/SeismicCatalog/Http/Controllers/Web/SeismicCatalogController.php`|C|index, detail, history, globales, denied|14, 19, 26, 28, 50, 57, 64|
|`app/Modules/SeismicCatalog/Infrastructure/Persistence/CiEventWriter.php`|P|__construct, save|13, 15, 19, 31, 32, 34, 35|
|`app/Modules/SeismicCatalog/Infrastructure/Persistence/CiReportEvidenceCatalog.php`|P|__construct, sgcEvents, updateCounts|12, 18|
|`app/Modules/SeismicCatalog/Infrastructure/Persistence/CiSeismicEventRepository.php`|P|__construct, list, recent, get, history, countHistory|—|
|`app/Modules/SeismicCatalog/Infrastructure/Persistence/SismoModel.php`|P|obtenerTodos, obtenerRecientes, obtenerRecientesFiltrados, distanciaKm, guardarEventos, guardarEventosSgc, contarHistorico, obtenerHistorico, obtenerPorId, obtenerParaConsolidar, vincularAlias|223, 226, 251, 327, 367, 368, 369, 370, 371|
|`app/Modules/SeismicCatalog/Presentation/Views/sismos/detail/index.php`|V|—|147|
|`app/Modules/SeismicCatalog/Presentation/Views/sismos/historico/index.php`|V|—|114|
|`app/Modules/SeismicCatalog/Presentation/Views/sismos/list/index.php`|V|—|325|
|`app/Modules/SeismicIngestion/Infrastructure/Persistence/CiIngestionAuditRepository.php`|P|__construct, record|12|
|`app/Modules/SensorNetwork/Http/Controllers/Api/V1/SensorNetworkController.php`|C|config, red, health, registro, estado, deteccion, alertas, desactivar|183|
|`app/Modules/SensorNetwork/Http/Controllers/Web/SensorNetworkController.php`|C|index|11|
|`app/Modules/SensorNetwork/Infrastructure/Persistence/CiDetectionRepository.php`|P|__construct, contarDesde, findDuplicate, insert, recientes, assignCluster|16, 23|
|`app/Modules/SensorNetwork/Infrastructure/Persistence/CiDeviceRepository.php`|P|__construct, buscarPorUuid, buscarPorToken, insert, update, find, activosRecientes, candidatosParaAlerta|16, 21|
|`app/Modules/SensorNetwork/Infrastructure/Persistence/CiNetworkStatistics.php`|P|__construct, read|28, 33, 34, 38, 43, 59, 87|
|`app/Modules/SensorNetwork/Infrastructure/Persistence/RedDetectionModel.php`|P|recientes, contarDesde, ultimas|—|
|`app/Modules/SensorNetwork/Infrastructure/Persistence/RedDeviceModel.php`|P|buscarPorUuid, buscarPorToken, activosRecientes, candidatosParaAlerta|—|
|`app/Modules/SensorNetwork/Presentation/Views/red/index.php`|V|—|608|
|`app/Modules/System/Http/Controllers/HealthController.php`|C|index|13, 15|
|`app/Modules/System/Http/Controllers/PagesController.php`|C|about, mobile, privacy, cookies, terms, processing|12, 13, 14, 20, 21, 34|
|`app/Modules/System/Presentation/Views/acerca-de/index.php`|V|—|263|
|`app/Modules/System/Presentation/Views/app-movil/index.php`|V|—|93|
|`app/Modules/System/Presentation/Views/legal/index.php`|V|—|38|
|`app/Modules/System/Presentation/Views/politica-cookies/index.php`|V|—|30|
|`app/Modules/System/Presentation/Views/politica-privacidad/index.php`|V|—|31|
|`app/Modules/System/Presentation/Views/terminos-uso/index.php`|V|—|30|
|`app/Views/errors/cli/error_404.php`|T|—|—|
|`app/Views/errors/cli/error_exception.php`|T|—|—|
|`app/Views/errors/cli/production.php`|T|—|—|
|`app/Views/errors/html/error_400.php`|T|—|—|
|`app/Views/errors/html/error_404.php`|T|—|—|
|`app/Views/errors/html/error_exception.php`|T|—|227, 345, 346|
|`app/Views/errors/html/production.php`|T|—|—|
|`app/Views/layouts/main.php`|T|—|3, 5|
|`app/Views/welcome_message.php`|T|—|—|
|`app/themes/dark/main.php`|T|—|—|
|`app/themes/default/main.php`|T|—|—|

## Dependencias de identificadores

Revisar estas líneas antes de sustituir tipos, contratos o claves de búsqueda. Incluye referencias por nombre y conversiones candidatas. No todas las conversiones corresponden a una PK.

- `app/Commands/RedLimpiar.php` · 41
- `app/Commands/SigraDbOptimize.php` · 51
- `app/Modules/Alerting/Application/AlertingService.php` · 58, 120, 233, 240, 254, 258, 279, 331, 336
- `app/Modules/Alerting/Application/Commands/DeliverAlert/AlertDeliveryHandler.php` · 37, 44, 45
- `app/Modules/Alerting/Application/Contracts/AlertRepository.php` · 14, 15
- `app/Modules/Alerting/Application/Contracts/DeliveryRepository.php` · 9, 10, 12
- `app/Modules/Alerting/Domain/PwaveFusion.php` · 53, 198, 282
- `app/Modules/Alerting/Infrastructure/Persistence/CiAlertRepository.php` · 23, 25
- `app/Modules/Alerting/Infrastructure/Persistence/CiDeliveryRepository.php` · 10, 12, 13, 20
- `app/Modules/Alerting/Infrastructure/Persistence/RedAlertModel.php` · 17, 21, 59
- `app/Modules/Alerting/Infrastructure/Persistence/RedDeliveryModel.php` · 17, 19, 20, 35, 37, 42, 48, 49
- `app/Modules/CitizenReports/Domain/CitizenReportMatcher.php` · 33, 40, 50, 62
- `app/Modules/CitizenReports/Infrastructure/Persistence/CiCitizenReportRepository.php` · 49, 66
- `app/Modules/SeismicCatalog/Domain/Services/SourceProvenance.php` · 14, 15, 42
- `app/Modules/SeismicCatalog/Http/Resources/SeismicEventResource.php` · 27
- `app/Modules/SeismicCatalog/Infrastructure/Persistence/SismoModel.php` · 33, 61, 223, 328, 329, 336, 367, 368, 369, 370
- `app/Modules/SeismicIngestion/Application/Commands/SyncEvents/SyncEventsHandler.php` · 58, 65, 66
- `app/Modules/SeismicIngestion/Infrastructure/Sources/AdditionalGeoJsonSource.php` · 94
- `app/Modules/SeismicIngestion/Infrastructure/Sources/SgcClient.php` · 103
- `app/Modules/SeismicIngestion/Infrastructure/Sources/UsgsClient.php` · 138
- `app/Modules/SensorNetwork/Application/Commands/RegisterDetection/RegisterDetectionHandler.php` · 49, 55, 66, 72, 87
- `app/Modules/SensorNetwork/Application/Contracts/DetectionRepository.php` · 9, 10, 13
- `app/Modules/SensorNetwork/Application/Contracts/DeviceRepository.php` · 12, 13
- `app/Modules/SensorNetwork/Application/SensorNetworkService.php` · 82, 136, 138, 180, 191
- `app/Modules/SensorNetwork/Infrastructure/Persistence/CiDetectionRepository.php` · 10, 12, 13, 22, 23
- `app/Modules/SensorNetwork/Infrastructure/Persistence/CiDeviceRepository.php` · 20, 22
- `app/Modules/SensorNetwork/Infrastructure/Persistence/RedDetectionModel.php` · 17, 19, 31, 47, 50
- `app/Modules/SensorNetwork/Infrastructure/Persistence/RedDeviceModel.php` · 17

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
