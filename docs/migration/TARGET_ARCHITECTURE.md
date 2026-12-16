# Objetivo sujeto a aprobación humana

Aplicar AZYRON MVC Standard v1.0 sin importar las entidades de ejemplo del restaurante. Esta propuesta no constituye un MER físico aprobado. Mantener las ocho responsabilidades actuales como hipótesis de trabajo hasta comparar la base local. Si se ratifican ocho tablas funcionales y la exclusión de migrations, se esperan 8 modelos, 8 controladores, 8 directorios principales, 40 directorios de operación, 200 archivos de vistas, 40 permisos y 216 archivos MVC. Recalcular si se aprueban estructuras adicionales.

|Tabla actual|Nombre propuesto de clase en Models y Controllers|Directorio propuesto en Views|Contrato a conservar|
|---|---|---|---|
|sismos|SeismicEvents|seismic_events|Claves de proveedor, detalle, alias, historial y agregados|
|citizen_reports|CitizenReports|citizen_reports|Reporte privado, evidencia y conciliación|
|red_devices|RedDevices|red_devices|Registro, preferencias y credenciales|
|red_detections|RedDetections|red_detections|Idempotencia por dispositivo y tiempo|
|red_alerts|RedAlerts|red_alerts|Fusión, alerta oficial, cancelación y UUID|
|red_alert_deliveries|RedAlertDeliveries|red_alert_deliveries|Una entrega por par y estado de recepción|
|sigra_ingestion_batches|SigraIngestionBatches|sigra_ingestion_batches|Historial de ejecución y resumen|
|sigra_alert_decisions|SigraAlertDecisions|sigra_alert_decisions|Evidencia y versión de algoritmo|

Ratificar si red es prefijo de producto o debe traducirse a network. Acordar traducción de columnas españolas y nombres de FK, en particular event_id, canonical_event_id y cluster_id. Preservar nombres de intercambio mediante traducción explícita en el límite HTTP. No renombrar ni eliminar columnas sin diccionario de equivalencias aprobado.

## Ciclo y acceso

Cada modelo PHP plano declara tabla, id inmutable, campos y consultas parametrizadas. Cada controlador homónimo en su namespace únicamente delega list, create, delete, edit y view al index.php de la operación mediante despacho interno CI4 que devuelva la respuesta HTTP. Ratificar mecanismo antes de escribirlo. Sin renderizado que active escrituras.

Cada operación contiene index.php para sesión, permiso, objeto, alcance y preparación, deny.php para finalizar con rechazo seguro, form.php para presentación escapada, validator.php para repetir controles y normalizar lista permitida, y procesor.php para transacción, bloqueo, revalidación y respuesta. GET solo lectura. En POST aplicar CSRF cuando corresponda y 303 para formularios exitosos. Mantener JSON, estados y cabeceras pactados para API. Sin rutas directas a archivos ni operaciones ficticias.

Cada fila genera permisos con prefijo de la tabla ratificada y sufijos .list, .create, .delete, .edit y .view. Denegar por defecto. No otorgar edición o borrado por disponer del archivo. Ratificar accesos anónimos actuales, autenticación de API, propiedad del dispositivo y ejecución programada. No se deducen roles o sucursales. Mantener denegaciones de edición y borrado de eventos. Reportar mediante sismos/create corresponde a citizen_reports.create.

Aprobar antes del cambio cómo se direccionan salud, páginas legales, idioma, raíz, CLI, sondeo y acciones de red que no tienen equivalencia CRUD directa. Acordar qué utilidades comunes conservar para transporte, fusión, geografía, caché, reloj, autenticación y serialización. No añadir capas ni borrar adaptadores que todavía tengan consumidores.

## Identidad y relaciones

- PK y FK internas CHAR(13) ASCII con collation binaria compatible, patrón ^[0-9A-F]{13}$ y sin autoincremento. Helper exclusivo del servidor. Ratificar random_bytes frente a uniqid. Con 52 bits aleatorios y un millón de inserciones en una tabla, la probabilidad aproximada de al menos una colisión antes de reintentos es 0,011 %. Imponer PK y reintento acotado solo ante colisión de la PK generada.
- No truncar claves, convertir cadenas a entero ni inferir identidad por longitud. Conservar equivalencia biyectiva por tabla y tipo original para BIGINT, sismos.id y batch_id. Acordar almacenamiento y generación de equivalentes antiguos para altas posteriores al corte. Los UUID, tokens, HMAC, candidate_id y claves de fuentes tienen semántica independiente.
- Para las seis relaciones del [MER](CURRENT_DATABASE.md) conservar nulabilidad y únicos. Proponer inicialmente RESTRICT en actualizaciones y borrados hasta resolver retención, anonimización y orden de purga. No activar FK sobre huérfanos. Revisar índices de búsqueda inversa, carga y bloqueos. No asumir cascadas ni inventar fechas históricas.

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
