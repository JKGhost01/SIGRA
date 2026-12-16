# SIGRA actual

Corte local del 16 de diciembre de 2026 sobre f164b6e con cambios previos, incluido tools/separate-mobile.sh y marcadores de writable ausentes. PHP ^8.2, CI4 incorporado en system (Composer declara reemplazo 4.7.3), MySQLi. Entradas index.php y public/index.php, spark para CLI. Verificar raíz efectiva del servidor. El repositorio contiene también dos sw.js y recursos offline.

## Recorridos que deben conservarse

- app/Config/Routes.php carga cuatro ficheros HTTP. app/Config/Services.php conecta los módulos con Shared y Libraries. Las clases cortas de Models prolongan implementaciones de Modules. Controllers/Sismos conserva métodos históricos que no equivalen por sí solos a rutas públicas.
- SeismicCatalog consulta detalle, historial, recientes, globales y alertas. El modelo resuelve alias y filtra eventos públicos. Conservar paginación, filtros, formatos JSON, mapas, capas, coordenadas, idiomas, temas y navegación sin conexión.
- SeismicIngestion comparte catalogRefresh entre sondeo web y SigraSync. RefreshCatalogHandler condiciona SyncEventsHandler mediante runIfDue. Preservar exclusión mutua, cadencia, disponibilidad parcial, procedencia, consolidación y auditoría de lotes. Mantener tratamiento de fuentes SGC, USGS, EMSC, GEONET, GEOFON e INGV sin asumir que todas están habilitadas.
- CitizenReports recibe por sismos/create, protege el formulario, deduplica y reconcilia evidencia privada con el catálogo. Conservar HMAC, consentimiento, límites, expiración y agregado público.
- SensorNetwork registra, actualiza y desactiva terminales y recibe detecciones. Alerting aplica PwaveFusion, umbrales, cancelación, decisiones, asociación y entregas. Preservar UUID, claves de dispositivo y canal FCM. System atiende salud, información legal y versión móvil desde GitHub. El cliente móvil externo no se valida aquí.
- Dependencias Composer según manifest, incluidas desarrollo y extensiones
- php ^8.2
- ext-curl *
- ext-intl *
- ext-mbstring *
- ext-mysqli *
- laminas/laminas-escaper ^2.18
- psr/log ^3.0
- phpstan/phpstan ^2.2.14

## Rutas y filtros declarados

### app/Config/Routes.php

~~~php
<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', static fn () => redirect()->to('/sismos'));
$routes->get('language/(:segment)', 'Language::change/$1');
foreach (['SeismicCatalog', 'CitizenReports', 'SensorNetwork', 'System'] as $module) {
    require APPPATH . 'Modules/' . $module . '/Http/Routes.php';
}
~~~

### app/Modules/CitizenReports/Http/Routes.php

~~~php
<?php

$controller = '\App\Modules\CitizenReports\Http\Controllers\CitizenReportController';
$routes->get('sismos/create', $controller . '::index', ['filter' => ['csrf', 'reportguard']]);
$routes->post('sismos/create', $controller . '::store', ['filter' => ['csrf', 'reportguard']]);
~~~

### app/Modules/SeismicCatalog/Http/Routes.php

~~~php
<?php

use App\Modules\SeismicCatalog\Http\Controllers\Web\SeismicCatalogController;
use App\Modules\SeismicCatalog\Http\Controllers\Api\V1\SeismicEventsController;

$web = '\\' . SeismicCatalogController::class;
$api = '\\' . SeismicEventsController::class;
$routes->get('sismos', $web . '::index');
$routes->get('sismos/globales', $web . '::globales');
$routes->get('sismos/historico', $web . '::history');
$routes->get('sismos/detalle/(:segment)', $web . '::detail/$1');
foreach (['edit', 'delete'] as $operation) {
    $routes->match(['GET', 'POST'], 'sismos/' . $operation . '/(:segment)', $web . '::denied', ['filter' => 'denyeventwrites']);
}
foreach (['api/sismos', 'api/v1/sismos'] as $prefix) {
    foreach (['recent' => 'recent', 'ultimo' => 'latest', 'alertas' => 'alerts', 'detalle/(:segment)' => 'detail/$1'] as $path => $action) {
        $routes->get($prefix . '/' . $path, $api . '::' . $action, ['filter' => 'apiauth:catalog']);
    }
}

$routes->get('sismos/sync', '\\App\\Modules\\SeismicCatalog\\Http\\Controllers\\Web\\CatalogPollingController::index');
~~~

### app/Modules/SensorNetwork/Http/Routes.php

~~~php
<?php

$routes->get('red', '\\App\\Modules\\SensorNetwork\\Http\\Controllers\\Web\\SensorNetworkController::index');
$controller = '\App\Modules\SensorNetwork\Http\Controllers\Api\V1\SensorNetworkController';
foreach (['api/red', 'api/v1/red'] as $prefix) {
    foreach (['config', 'red', 'health'] as $action) $routes->get($prefix . '/' . $action, $controller . '::' . $action);
    $routes->get($prefix . '/alertas', $controller . '::alertas', ['filter' => 'apiauth:network']);
    foreach (['registro', 'estado', 'deteccion', 'desactivar'] as $action) {
        $routes->post($prefix . '/' . $action, $controller . '::' . $action, ['filter' => 'apiauth:network']);
    }
}
~~~

### app/Modules/System/Http/Routes.php

~~~php
<?php

$routes->get('api/health', '\App\Modules\System\Http\Controllers\HealthController::index');
$routes->get('api/v1/health', '\App\Modules\System\Http\Controllers\HealthController::index');
$pages = '\App\Modules\System\Http\Controllers\PagesController';
foreach (['app-movil' => 'mobile', 'acerca-de' => 'about', 'politica-privacidad' => 'privacy', 'tratamiento-datos' => 'processing', 'politica-cookies' => 'cookies', 'terminos-uso' => 'terms'] as $path => $action) {
    $routes->get($path, $pages . '::' . $action);
}
~~~

## Código de apoyo y dependencias internas

El inventario MVC y de persistencia está en [la auditoría](ARCHITECTURE_AUDIT.md). Las referencias siguientes son estáticas. La presencia de una clase o de un dominio no demuestra su uso en ejecución.

- `app/.htaccess`
- `app/Commands/CancelAlert.php` · run
- `app/Commands/RedEstado.php` · run
- `app/Commands/RedLimpiar.php` · run
- `app/Commands/SigraDbOptimize.php` · run
- `app/Commands/SigraDbReset.php` · run
- `app/Commands/SigraSync.php` · run
- `app/Commands/SigraTranslate.php` · run
- `app/Common.php`
- `app/Config/App.php`
- `app/Config/Autoload.php`
- `app/Config/Boot/development.php`
- `app/Config/Boot/production.php`
- `app/Config/Boot/testing.php`
- `app/Config/CURLRequest.php`
- `app/Config/Cache.php`
- `app/Config/CitizenReports.php` · __construct
- `app/Config/Constants.php`
- `app/Config/ContentSecurityPolicy.php`
- `app/Config/Cookie.php`
- `app/Config/Cors.php`
- `app/Config/Database.php` · __construct
- `app/Config/DocTypes.php`
- `app/Config/Email.php`
- `app/Config/Encryption.php`
- `app/Config/Events.php`
- `app/Config/Exceptions.php` · handler
- `app/Config/Feature.php`
- `app/Config/Filters.php`
- `app/Config/ForeignCharacters.php`
- `app/Config/Format.php`
- `app/Config/Generators.php`
- `app/Config/Honeypot.php`
- `app/Config/Hostnames.php`
- `app/Config/Images.php`
- `app/Config/Kint.php`
- `app/Config/Legal.php` · __construct, contactReady
- `app/Config/Logger.php`
- `app/Config/Migrations.php`
- `app/Config/Mimes.php` · guessTypeFromExtension, guessExtensionFromType
- `app/Config/Modules.php`
- `app/Config/Optimize.php`
- `app/Config/Pager.php`
- `app/Config/Paths.php`
- `app/Config/Publisher.php`
- `app/Config/Quakes.php` · __construct
- `app/Config/Red.php` · __construct
- `app/Config/Routes.php`
- `app/Config/Routing.php`
- `app/Config/Security.php`
- `app/Config/SeismicMap.php` · __construct
- `app/Config/Services.php` · sigraClock, catalogReader, listEvents, getEvent, listHistory, reportPolicy, reportValidator, reconcileCitizenReports, submitCitizenReport, syncEvents, catalogRefresh, mobileRelease, providerHealth, healthCheck, networkSettings, sensorNetwork, alerting
- `app/Config/Session.php`
- `app/Config/Sgc.php`
- `app/Config/Sigra.php` · __construct, label
- `app/Config/Toolbar.php`
- `app/Config/Translator.php` · __construct
- `app/Config/UserAgents.php`
- `app/Config/Validation.php`
- `app/Config/View.php`
- `app/Config/WorkerMode.php`
- `app/Database/Migrations/20261104000001_CreateSigraSchema.php` · up, down
- `app/Database/Migrations/20261112000001_CreateCitizenReports.php` · up, down
- `app/Database/Migrations/20261112000002_CreateArchitectureAudit.php` · up, down
- `app/Database/Migrations/20261113000001_RepairUsgsCoordinates.php` · up, down
- `app/Database/Migrations/20261119000001_AddCanonicalEvent.php` · up, down
- `app/Database/Migrations/20261120000001_AddReportConsent.php` · up, down
- `app/Database/Seeds/SigraSeeder.php` · run
- `app/Database/Seeds/SismosSeeder.php` · run
- `app/Filters/CitizenReportGuard.php` · before, after
- `app/Filters/DenyEventWrites.php` · before, after
- `app/Filters/LocaleFilter.php` · before, after
- `app/Helpers/sigra_helper.php`
- `app/Language/en/Releases.php`
- `app/Language/en/Sigra.php`
- `app/Language/en/Validation.php`
- `app/Language/es/Releases.php`
- `app/Language/es/Sigra.php`
- `app/Libraries/ApiInput.php`
- `app/Libraries/ApiResponses.php`
- `app/Libraries/CitizenReportMatcher.php` · __construct
- `app/Libraries/CitizenReportService.php` · __construct, validate, submit, reconcile
- `app/Libraries/FcmService.php` · __construct, estaConfigurado, enviar
- `app/Libraries/PwaveFusion.php`
- `app/Libraries/QuakeSyncService.php` · __construct, sync
- `app/Libraries/RedApiException.php`
- `app/Libraries/RedNetworkService.php` · __construct, configPublica, registrarDispositivo, autenticar, latir, registrarDeteccion, alertasCercanas, estadisticasPublicas, crearAlertaSgc, desactivarDispositivo
- `app/Libraries/ReportFormGuard.php` · issue, verify
- `app/Libraries/SgcClient.php`
- `app/Libraries/TranslationService.php` · __construct, setProvider, translate
- `app/Libraries/UsgsClient.php`
- `app/Modules/Alerting/Application/AlertingService.php` · __construct, alertasCercanas, crearAlertaSgc, evaluarEvento, serializarAlerta, contarAlertasActivas, cancel
- `app/Modules/Alerting/Application/Commands/DeliverAlert/AlertDeliveryHandler.php` · __construct, handle
- `app/Modules/Alerting/Application/Contracts/AlertDecisionLog.php` · record
- `app/Modules/Alerting/Application/Contracts/AlertRepository.php` · buscarPorUuid, activas, buscarPorSource, recienteCercana, insert, find, update, countActive, expirarVencidas
- `app/Modules/Alerting/Application/Contracts/AlertStatisticsReader.php` · summary
- `app/Modules/Alerting/Application/Contracts/DeliveryRepository.php` · marcarVistas, findDelivery, insert, update
- `app/Modules/Alerting/Application/Contracts/OfficialEventNotifier.php` · catalogUpdated
- `app/Modules/Alerting/Application/Contracts/PushPublisher.php` · estaConfigurado, enviar
- `app/Modules/Alerting/Application/OfficialEventNotifier.php` · __construct, catalogUpdated
- `app/Modules/Alerting/Domain/AlertCandidate.php` · __construct, transition
- `app/Modules/Alerting/Domain/CandidateState.php`
- `app/Modules/Alerting/Domain/MagnitudeDisplay.php` · color, level
- `app/Modules/Alerting/Domain/PwaveFusion.php` · __construct, estimarOrigen, estimarMagnitud, estimarConfianza, radioAlertaKm, segundosHastaOndaS, nivelAlerta, distanciaKm, agrupar
- `app/Modules/Alerting/Infrastructure/FcmPublisher.php` · __construct, estaConfigurado, enviar
- `app/Modules/CitizenReports/Application/Commands/ReconcileReports/ReconcileReportsHandler.php` · __construct, reconcile, handle
- `app/Modules/CitizenReports/Application/Commands/SubmitReport/SubmitCitizenReportHandler.php` · __construct, handle
- `app/Modules/CitizenReports/Application/Commands/SubmitReport/SubmitReportCommand.php` · __construct
- `app/Modules/CitizenReports/Application/Contracts/CitizenReportRepository.php` · transaction, canSubmit, insert, recentReports, updateReports, expireAndPurge
- `app/Modules/CitizenReports/Application/Contracts/ReportReconciler.php` · reconcile
- `app/Modules/CitizenReports/Domain/CitizenReportMatcher.php` · __construct, classify
- `app/Modules/CitizenReports/Domain/ReportPolicy.php` · __construct
- `app/Modules/CitizenReports/Domain/ReportRejected.php` · __construct
- `app/Modules/CitizenReports/Domain/ReportValidator.php` · __construct, validate
- `app/Modules/CitizenReports/Http/Requests/SubmitCitizenReportRequest.php` · input, canonical
- `app/Modules/CitizenReports/Http/Routes.php`
- `app/Modules/SeismicCatalog/Application/Contracts/EventWriter.php` · save
- `app/Modules/SeismicCatalog/Application/Contracts/ReportEvidenceCatalog.php` · sgcEvents, updateCounts
- `app/Modules/SeismicCatalog/Application/Contracts/SeismicEventReader.php` · list, recent, get, history, countHistory
- `app/Modules/SeismicCatalog/Application/DTO/PaginatedEvents.php` · __construct
- `app/Modules/SeismicCatalog/Application/DTO/Pagination.php` · __construct, offset
- `app/Modules/SeismicCatalog/Application/DTO/SeismicEventDTO.php` · __construct
- `app/Modules/SeismicCatalog/Application/Queries/GetEvent/GetEventHandler.php` · __construct, handle
- `app/Modules/SeismicCatalog/Application/Queries/ListEvents/ListEventsHandler.php` · __construct, handle, recent
- `app/Modules/SeismicCatalog/Application/Queries/ListEvents/ListEventsQuery.php` · __construct
- `app/Modules/SeismicCatalog/Application/Queries/ListHistory/ListHistoryHandler.php` · __construct, handle, page
- `app/Modules/SeismicCatalog/Domain/Services/SourceProvenance.php` · references, sources, retain
- `app/Modules/SeismicCatalog/Domain/ValueObjects/Coordinates.php` · __construct
- `app/Modules/SeismicCatalog/Http/Requests/ListEventsRequest.php` · parse
- `app/Modules/SeismicCatalog/Http/Resources/SeismicEventResource.php` · serialize
- `app/Modules/SeismicCatalog/Http/Routes.php`
- `app/Modules/SeismicCatalog/Presentation/ViewModels/ListEventsViewModel.php` · __construct, fromResult
- `app/Modules/SeismicIngestion/Application/Commands/RefreshCatalog/RefreshCatalogHandler.php` · __construct, handle
- `app/Modules/SeismicIngestion/Application/Commands/SyncEvents/SyncEventsHandler.php` · __construct, handle
- `app/Modules/SeismicIngestion/Application/Contracts/IngestionAuditRepository.php` · record
- `app/Modules/SeismicIngestion/Application/Contracts/RefreshCoordinator.php` · runIfDue
- `app/Modules/SeismicIngestion/Application/DTO/CatalogRefreshResult.php` · __construct, cached
- `app/Modules/SeismicIngestion/Domain/Contracts/SeismicSource.php` · name, fetch
- `app/Modules/SeismicIngestion/Domain/Contracts/SourceUnavailable.php` · __construct
- `app/Modules/SeismicIngestion/Domain/Services/CatalogConsolidator.php` · __construct, consolidate
- `app/Modules/SeismicIngestion/Domain/Services/EventDeduplicator.php` · __construct, unique, correlate
- `app/Modules/SeismicIngestion/Domain/Services/ProviderEventValidator.php` · measurement, scientificFields, sourceId
- `app/Modules/SeismicIngestion/Infrastructure/Scheduling/FileRefreshCoordinator.php` · __construct, runIfDue
- `app/Modules/SeismicIngestion/Infrastructure/Sources/AdditionalGeoJsonSource.php` · __construct, name, fetch
- `app/Modules/SeismicIngestion/Infrastructure/Sources/CiFeedTransport.php` · __construct, json
- `app/Modules/SeismicIngestion/Infrastructure/Sources/FeedTransport.php` · json
- `app/Modules/SeismicIngestion/Infrastructure/Sources/FileProviderHealth.php` · __construct, snapshot
- `app/Modules/SeismicIngestion/Infrastructure/Sources/SgcClient.php` · __construct, obtenerEventos
- `app/Modules/SeismicIngestion/Infrastructure/Sources/SgcSourceAdapter.php` · __construct, name, fetch
- `app/Modules/SeismicIngestion/Infrastructure/Sources/UsgsClient.php` · __construct, obtenerEventos
- `app/Modules/SeismicIngestion/Infrastructure/Sources/UsgsSourceAdapter.php` · __construct, name, fetch
- `app/Modules/SensorNetwork/Application/Commands/RegisterDetection/RegisterDetectionHandler.php` · __construct, handle
- `app/Modules/SensorNetwork/Application/Contracts/DetectionRepository.php` · contarDesde, findDuplicate, insert, recientes, assignCluster
- `app/Modules/SensorNetwork/Application/Contracts/DeviceRepository.php` · buscarPorUuid, buscarPorToken, insert, update, find, activosRecientes, candidatosParaAlerta
- `app/Modules/SensorNetwork/Application/Contracts/NetworkStatistics.php` · read
- `app/Modules/SensorNetwork/Application/NetworkSettings.php` · __construct
- `app/Modules/SensorNetwork/Application/SensorNetworkService.php` · __construct, configPublica, registrarDispositivo, autenticar, latir, registrarDeteccion, estadisticasPublicas, desactivarDispositivo, alertasCercanas, crearAlertaSgc
- `app/Modules/SensorNetwork/Http/Requests/NetworkPayloadRequest.php` · parse
- `app/Modules/SensorNetwork/Http/Routes.php`
- `app/Modules/System/Application/Contracts/AvailabilityProbe.php` · available
- `app/Modules/System/Application/Queries/HealthHandler.php` · __construct, handle
- `app/Modules/System/Http/Routes.php`
- `app/Modules/System/Infrastructure/DatabaseAvailabilityProbe.php` · available
- `app/Modules/System/Infrastructure/GithubMobileRelease.php` · __construct, snapshot
- `app/Modules/System/Presentation/ViewModels/LegalContent.php` · documents
- `app/Shared/Application/CacheStore.php` · get, save
- `app/Shared/Application/OperationRejected.php` · __construct
- `app/Shared/Application/TransactionManager.php` · run
- `app/Shared/Domain/Clock.php` · now
- `app/Shared/Domain/ExternalUrl.php` · http
- `app/Shared/Domain/GeoDistance.php` · km
- `app/Shared/Http/ApiAuthentication.php` · before, after
- `app/Shared/Http/ApiInput.php` · number, integer, text, coordinates, networkPayload
- `app/Shared/Http/ApiResponses.php`
- `app/Shared/Http/CorrelationId.php` · before, after
- `app/Shared/Http/ErrorResponder.php` · respond
- `app/Shared/Infrastructure/CiCacheStore.php` · get, save
- `app/Shared/Infrastructure/CiTransactionManager.php` · __construct, run
- `app/Shared/Infrastructure/SystemClock.php` · now
- `app/Views/errors/html/debug.css`
- `app/Views/errors/html/debug.js`
- `app/index.html`

## Dominios literales en aplicación, interfaz y herramientas propias

127.0.0.1, accounts.example.com, api-free.deepl.com, api.geonet.org.nz, api.github.com, api.mymemory.translated.net, archive.sgc.gov.co, cancilleria.gov.co, cdn.jsdelivr.net, cesium.com, codeigniter.com, codeigniter4.github.io, creativecommons.org, data.ingv.it, developer.mozilla.org, earthquake.usgs.gov, example.com, example.test, fcm.googleapis.com, fonts.googleapis.com, fonts.gstatic.com, forum.codeigniter.com, geofon.gfz.de, github.com, httpd.apache.org, join.slack.com, kint-php.github.io, libretranslate.com, maps.openquake.org, media.example.com, oauth2.googleapis.com, php.net, raw.githubusercontent.com, registry.npmjs.org, server.arcgisonline.com, terremoti.ingv.it, tile.openstreetmap.org, tile.opentopomap.org, tldp.org, tools.ietf.org, translate.googleapis.com, unpkg.com, webservices.ingv.it, www.duckduckgo.com, www.example.com, www.geonet.org.nz, www.gnu.org, www.googleapis.com, www.gsp.com, www.html5rocks.com, www.php.net, www.seismicportal.eu, www.w3.org

## Interfaz, automatización y pruebas disponibles

- .github/ISSUE_TEMPLATE/bug_report.yml
- .github/ISSUE_TEMPLATE/documentation.yml
- .github/ISSUE_TEMPLATE/feature_request.yml
- .github/workflows/php-lint.yml
- deploy/auditoria-modular.sql
- deploy/corregir-coordenadas-usgs.sql
- public/.htaccess
- public/assets/css/seismic-globe.css
- public/assets/js/mapa-sismos.js
- public/assets/js/modules/seismic-map/catalog.js
- public/assets/js/modules/seismic-map/globe.js
- public/assets/js/modules/seismic-map/hazard.js
- public/assets/js/modules/seismic-map/layout.js
- public/assets/js/sigra-red.js
- public/index.php
- public/manifest.webmanifest
- public/offline.html
- public/sw.js
- tests/ApiHttpTest.py
- tests/ApiRedContractTest.php
- tests/ApiResponsesTest.php
- tests/ApiSismosControllerTest.php
- tests/CitizenReportHttpTest.py
- tests/CitizenReportLogicTest.php
- tests/CitizenReportsTest.php
- tests/Contract/fixtures/legacy-event.json
- tests/Contract/fixtures/providers/geofon-public-event.json
- tests/Contract/fixtures/providers/ingv-public-event.json
- tests/Contract/fixtures/providers/sgc-synthetic-event.json
- tests/Contract/fixtures/providers/usgs-public-event.json
- tests/Feature/LegalPresentationTest.php
- tests/Feature/ModularPresentationTest.php
- tests/Feature/ScheduledSyncCommandTest.php
- tests/Fixtures/CesiumMapPage.php
- tests/Integration/AlertAtomicityTest.php
- tests/Integration/HistoryPaginationTest.php
- tests/Integration/HttpDatabaseTest.py
- tests/Integration/HttpFixture.php
- tests/Integration/MigrateTestDatabase.php
- tests/Integration/ReportConsentEvidenceTest.php
- tests/Integration/RepositoriesTest.php
- tests/Integration/UsgsCoordinateRepairTest.php
- tests/Integration/bootstrap.php
- tests/PwaveFusionTest.php
- tests/ScheduledSyncTest.py
- tests/SetupLocalTest.py
- tests/Support/NetworkPorts.php
- tests/Support/cgi.php
- tests/Unit/ArchitectureTest.php
- tests/Unit/AutomaticRefreshTest.php
- tests/Unit/CatalogConsolidatorTest.php
- tests/Unit/FeedTransportTest.php
- tests/Unit/IngestionTest.php
- tests/Unit/MobileReleaseTest.php
- tests/Unit/ProviderHeadersTest.php
- tests/Unit/ProviderHealthTest.php
- tests/Unit/ProviderNormalizationTest.php
- tests/Unit/SensorAlertingTest.php
- tests/Unit/SourceProvenanceTest.php
- tests/bootstrap.php
- tools/audit-source-sync.php
- tools/build-upload.py
- tools/check-git.py
- tools/install-sync-cron.py
- tools/package-lock.json
- tools/package.json
- tools/separate-mobile.sh
- tools/serve-local.ps1
- tools/setup-local.php
- tools/setup-remoto.php
- tools/sync-catalog.sh
- tools/test-architecture.sh
- tools/test-cesium-map.js
- tools/test-map-coordinates.js
- tools/test-map-filters.js
- tools/test-map-hazard.js
- tools/test-map-initial-view.js
- tools/test-map-responsive.js
- tools/test-mysql-architecture.py
- tools/test-service-worker.js
- tools/test-web.js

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
