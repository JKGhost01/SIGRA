# Base de datos y MER vigente reconstruido

SIGRA · f164b6e · 16 de diciembre de 2026. Fuente primaria en orden de versión

- app/Database/Migrations/20261104000001_CreateSigraSchema.php
- app/Database/Migrations/20261112000001_CreateCitizenReports.php
- app/Database/Migrations/20261112000002_CreateArchitectureAudit.php
- app/Database/Migrations/20261113000001_RepairUsgsCoordinates.php
- app/Database/Migrations/20261119000001_AddCanonicalEvent.php
- app/Database/Migrations/20261120000001_AddReportConsent.php

Ocho tablas de aplicación, 107 columnas declaradas. MySQLi, InnoDB. El esquema base solicita ROW_FORMAT DYNAMIC. No se verificaron motor, collation, prefijos, índices adicionales, vistas SQL, triggers, rutinas ni filas en un servidor. Las comprobaciones de existencia pueden omitir tablas ya creadas. El SQL de deploy/auditoria-modular.sql y docs/migraciones-legacy son vías alternativas o históricas, no nuevas entidades. docs/BASE_DATOS.md omite los dos registros de auditoría. La tabla interna migrations se configura en app/Config/Migrations.php y la genera CI4. Su exclusión requiere aprobación.

## Relaciones lógicas

~~~mermaid
erDiagram
    sismos o|--o{ sismos : canonical_event_id
    sismos o|--o{ citizen_reports : event_id
    red_devices ||--o{ red_detections : device_id
    red_alerts o|--o{ red_detections : cluster_id
    red_devices ||--o{ red_alert_deliveries : device_id
    red_alerts ||--o{ red_alert_deliveries : alert_id
    sigra_ingestion_batches {
        string batch_id PK
    }
    sigra_alert_decisions {
        bigint id PK
    }
~~~

Las líneas indican intención y nulabilidad. No hay FK, cascadas ni CHECK explícitos en estas creaciones. El borrado de un padre puede dejar huérfanos. La tabla de entregas resuelve N:M con par único. CiDetectionRepository asigna el ID de alerta a cluster_id. Comparar también device_uuid con el dispositivo referenciado. Validar alias sin ciclos y recalcular citizen_reports_count desde confirmados tras cada consolidación.

AlertingService toma el identificador de evento para source_id en alertas SGC, pero el par source/source_id admite orígenes diferentes y valores nulos. UNIQUE no impide múltiples NULL en MySQL. candidate_id identifica candidatos y decisiones, incluso referencias con prefijo alert: y UUID. No se deduce una FK universal ni una relación lote–evento. Conservar evidencia, metadatos, zona temporal y milisegundos originales.

## Diccionario e índices declarados

Transcripción compacta de Forge. constraint indica longitud o precisión y escala. null=true admite ausencia, el resto se espera obligatorio en MySQLi salvo diferencia del DDL efectivo. default solo figura si fue declarado. addKey con segundo argumento true define PK, addUniqueKey impone unicidad y los demás son índices secundarios. Los nombres omitidos los resuelve Forge.

### sismos

~~~php
id                        type = VARCHAR, constraint = 24, null = false
fecha_hora                type = DATETIME, null = false
latitud                   type = DECIMAL, constraint = 9,6, null = false
longitud                  type = DECIMAL, constraint = 9,6, null = false
magnitud                  type = DECIMAL, constraint = 3,1, null = false
profundidad               type = DECIMAL, constraint = 6,2, null = false, default = 0
ubicacion                 type = VARCHAR, constraint = 150, null = false
fuente                    type = VARCHAR, constraint = 20, null = false, default = SGC
estado                    type = VARCHAR, constraint = 20, null = false, default = automatico
sgc_metadata              type = TEXT, null = true
created_at                type = DATETIME, null = true
updated_at                type = DATETIME, null = true
citizen_reports_count     type = INT, unsigned = true, default = 0
canonical_event_id        type = VARCHAR, constraint = 24, null = true

addKey('id', true);
addKey('fecha_hora', false, false, 'sismos_fecha_idx');
addKey(['fuente', 'fecha_hora'], false, false, 'sismos_fuente_fecha_idx');
addKey(['fecha_hora', 'magnitud'], false, false, 'sismos_fecha_mag_idx');
addKey('magnitud', false, false, 'sismos_mag_idx');
addKey('canonical_event_id', false, false, 'sismos_canonical_idx');
~~~

### red_devices

~~~php
id                        type = BIGINT, constraint = 20, unsigned = true, auto_increment = true
device_uuid               type = VARCHAR, constraint = 64, null = false
device_token_hash         type = CHAR, constraint = 64, null = false
platform                  type = VARCHAR, constraint = 20, null = false, default = android
manufacturer              type = VARCHAR, constraint = 80, null = true
model                     type = VARCHAR, constraint = 120, null = true
os_version                type = VARCHAR, constraint = 30, null = true
app_version               type = VARCHAR, constraint = 30, null = true
fcm_token                 type = VARCHAR, constraint = 255, null = true
latitude                  type = DECIMAL, constraint = 9,6, null = true
longitude                 type = DECIMAL, constraint = 9,6, null = true
location_accuracy_m       type = FLOAT, null = true
location_updated_at       type = DATETIME, null = true
monitoring_enabled        type = TINYINT, constraint = 1, null = false, default = 0
notifications_enabled     type = TINYINT, constraint = 1, null = false, default = 1
alert_radius_km           type = SMALLINT, constraint = 5, unsigned = true, null = false, default = 250
min_magnitude             type = DECIMAL, constraint = 3,1, null = false, default = 3.0
battery_level             type = TINYINT, constraint = 3, unsigned = true, null = true
last_seen_at              type = DATETIME, null = true
last_detection_at         type = DATETIME, null = true
status                    type = VARCHAR, constraint = 16, null = false, default = active
created_at                type = DATETIME, null = true
updated_at                type = DATETIME, null = true

addKey('id', true);
addUniqueKey('device_uuid', 'red_devices_uuid_unique');
addUniqueKey('device_token_hash', 'red_devices_token_unique');
addKey(['status', 'last_seen_at'], false, false, 'red_devices_online_idx');
addKey(['status', 'notifications_enabled', 'last_seen_at'], false, false, 'red_devices_candidates_idx');
addKey('updated_at', false, false, 'red_devices_updated_idx');
~~~

### red_detections

~~~php
id                        type = BIGINT, constraint = 20, unsigned = true, auto_increment = true
device_id                 type = BIGINT, constraint = 20, unsigned = true, null = false
device_uuid               type = VARCHAR, constraint = 64, null = false
detected_at_ms            type = BIGINT, constraint = 20, unsigned = true, null = false
received_at_ms            type = BIGINT, constraint = 20, unsigned = true, null = false
latitude                  type = DECIMAL, constraint = 9,6, null = false
longitude                 type = DECIMAL, constraint = 9,6, null = false
accuracy_m                type = FLOAT, null = true
sta_lta_ratio             type = FLOAT, null = true
peak_accel_mps2           type = FLOAT, null = true
dominant_freq_hz          type = FLOAT, null = true
duration_ms               type = INT, constraint = 10, unsigned = true, null = true
confidence                type = DECIMAL, constraint = 4,3, null = false, default = 0.500
cluster_id                type = BIGINT, constraint = 20, unsigned = true, null = true
created_at                type = DATETIME, null = false

addKey('id', true);
addUniqueKey(['device_id', 'detected_at_ms'], 'red_detections_device_time_unique');
addKey('detected_at_ms', false, false, 'red_detections_time_idx');
addKey('cluster_id', false, false, 'red_detections_cluster_idx');
~~~

### red_alerts

~~~php
id                        type = BIGINT, constraint = 20, unsigned = true, auto_increment = true
alert_uuid                type = CHAR, constraint = 36, null = false
source                    type = VARCHAR, constraint = 16, null = false, default = crowd
source_id                 type = VARCHAR, constraint = 64, null = true
status                    type = VARCHAR, constraint = 16, null = false, default = active
latitude                  type = DECIMAL, constraint = 9,6, null = false
longitude                 type = DECIMAL, constraint = 9,6, null = false
depth_km                  type = DECIMAL, constraint = 6,2, null = false, default = 10.0
magnitude_estimated       type = DECIMAL, constraint = 3,1, null = false
confidence                type = DECIMAL, constraint = 4,3, null = false, default = 0.500
detection_count           type = INT, constraint = 10, unsigned = true, null = false, default = 0
device_count              type = INT, constraint = 10, unsigned = true, null = false, default = 0
radius_km                 type = DECIMAL, constraint = 6,1, null = false, default = 100.0
origin_time_ms            type = BIGINT, constraint = 20, unsigned = true, null = true
expires_at                type = DATETIME, null = false
details                   type = TEXT, null = true
created_at                type = DATETIME, null = true
updated_at                type = DATETIME, null = true

addKey('id', true);
addUniqueKey('alert_uuid', 'red_alerts_uuid_unique');
addUniqueKey(['source', 'source_id'], 'red_alerts_source_unique');
addKey(['status', 'expires_at'], false, false, 'red_alerts_status_expires_idx');
addKey(['source', 'created_at'], false, false, 'red_alerts_source_created_idx');
addKey('created_at', false, false, 'red_alerts_created_idx');
addKey('expires_at', false, false, 'red_alerts_expires_idx');
~~~

### red_alert_deliveries

~~~php
id                        type = BIGINT, constraint = 20, unsigned = true, auto_increment = true
alert_id                  type = BIGINT, constraint = 20, unsigned = true, null = false
device_id                 type = BIGINT, constraint = 20, unsigned = true, null = false
distance_km               type = DECIMAL, constraint = 6,1, null = false
seconds_to_s_wave         type = DECIMAL, constraint = 6,1, null = true
channel                   type = VARCHAR, constraint = 10, null = false, default = poll
status                    type = VARCHAR, constraint = 10, null = false, default = pending
sent_at                   type = DATETIME, null = true
seen_at                   type = DATETIME, null = true
error_message             type = VARCHAR, constraint = 255, null = true
created_at                type = DATETIME, null = false

addKey('id', true);
addUniqueKey(['alert_id', 'device_id'], 'red_deliveries_unique');
addKey(['device_id', 'created_at'], false, false, 'red_deliveries_device_idx');
addKey('created_at', false, false, 'red_deliveries_created_idx');
~~~

### citizen_reports

~~~php
id                        type = BIGINT, unsigned = true, auto_increment = true
reported_at               type = DATETIME
latitude                  type = DECIMAL, constraint = 9,6
longitude                 type = DECIMAL, constraint = 9,6
felt_intensity            type = DECIMAL, constraint = 3,1
place                     type = VARCHAR, constraint = 150
reporter_key              type = CHAR, constraint = 64
network_key               type = CHAR, constraint = 64
event_id                  type = VARCHAR, constraint = 24, null = true
status                    type = VARCHAR, constraint = 12, default = pending
created_at                type = DATETIME
consent_version           type = VARCHAR, constraint = 32, null = true
consent_at                type = DATETIME, null = true

addKey('id', true);
addKey(['status', 'reported_at']);
addKey('event_id');
addKey('created_at');
addKey(['reporter_key', 'created_at']);
addKey(['network_key', 'created_at']);
~~~

### sigra_ingestion_batches

~~~php
batch_id                  type = CHAR, constraint = 32
started_at_utc            type = DATETIME
finished_at_utc           type = DATETIME
duration_ms               type = INT, unsigned = true
saved_count               type = INT, unsigned = true
summary                   type = TEXT

addKey('batch_id', true);
addKey('started_at_utc');
~~~

### sigra_alert_decisions

~~~php
id                        type = BIGINT, unsigned = true, auto_increment = true
candidate_id              type = VARCHAR, constraint = 64
state                     type = VARCHAR, constraint = 24
algorithm_version         type = VARCHAR, constraint = 32
reason                    type = VARCHAR, constraint = 160
evidence                  type = TEXT
recorded_at_utc           type = DATETIME

addKey('id', true);
addKey(['candidate_id', 'recorded_at_utc']);
addKey('recorded_at_utc');
~~~

## Comprobación pendiente en copia local

Comparar SHOW CREATE TABLE, information_schema.COLUMNS, STATISTICS, TABLE_CONSTRAINTS, KEY_COLUMN_USAGE y REFERENTIAL_CONSTRAINTS con cada sección, además del historial de versiones. Registrar objetos extra y reglas de borrado antes de aprobar el MER. No ejecutar down ni reset. RepairUsgsCoordinates modifica datos y marca coordinate_order, AddReportConsent retiene evidencia en down. Comprobar por separado los registros SGI históricos, el antiguo source_id de sismos y raw_payload si existe una instalación anterior.

En system/Database/MigrationRunner.php, migrations declara id BIGINT unsigned autoincremental como PK, version, class, group y namespace VARCHAR(255), time y batch INT. No modificar este historial durante la conversión.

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
