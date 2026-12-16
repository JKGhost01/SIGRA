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
