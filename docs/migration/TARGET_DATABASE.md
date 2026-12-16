# SIGRA · MER físico para aprobación

Propuesta local del 16 de diciembre de 2026. El [diccionario de partida](CURRENT_DATABASE.md) forma parte del diseño. Las equivalencias de este documento sustituyen solo los elementos indicados. Conservar los demás nombres, tipos, precisión, valores predeterminados, nulabilidad e índices de ese diccionario. Comparar primero con el DDL del origen local y detener la conversión ante diferencias sin resolver.

## Entidades

~~~mermaid
erDiagram
    seismic_events o|--o{ seismic_events : canonical_seismic_event_id
    seismic_events o|--o{ citizen_reports : seismic_event_id
    red_devices ||--o{ red_detections : red_device_id
    red_alerts o|--o{ red_detections : red_alert_id
    red_devices ||--o{ red_alert_deliveries : red_device_id
    red_alerts ||--o{ red_alert_deliveries : red_alert_id
    sigra_ingestion_batches {
        string id PK
        string batch_id UK
    }
    sigra_alert_decisions {
        string id PK
    }
~~~

Ocho tablas funcionales InnoDB con texto utf8mb4. Conservar red como prefijo de producto en las cuatro tablas de la red móvil. Excluir únicamente migrations del inventario MVC por ser infraestructura de CI4. Mantener 8 modelos, 8 controladores, 40 operaciones, 200 archivos de vistas y 40 permisos. Sin tablas de usuarios o roles supuestas.

## Diccionario de equivalencias

|Origen|Destino|Preservación|
|---|---|---|
|sismos|seismic_events|id anterior pasa a external_id VARCHAR(24) NOT NULL UNIQUE. Mantener la clave pública incluso si coincide con el patrón interno.|
|sismos.fecha_hora, latitud, longitud|occurred_at, latitude, longitude|Conservar zona horaria, orden y precisión.|
|sismos.magnitud, profundidad, ubicacion|magnitude, depth_km, location|Conservar unidades y valores.|
|sismos.fuente, estado|source, status|Mantener valores literales existentes.|
|sismos.canonical_event_id|canonical_seismic_event_id|FK opcional a seismic_events.id. Sin autorreferencia directa ni ciclos.|
|citizen_reports.event_id|seismic_event_id|FK opcional a seismic_events.id. Conservar pendientes y evidencia de consentimiento.|
|red_detections.device_id|red_device_id|FK obligatoria a red_devices.id. Comprobar concordancia con device_uuid.|
|red_detections.cluster_id|red_alert_id|FK opcional a red_alerts.id.|
|red_alert_deliveries.device_id, alert_id|red_device_id, red_alert_id|FK obligatorias a red_devices.id y red_alerts.id respectivamente.|
|sigra_ingestion_batches.batch_id|batch_id CHAR(32) NOT NULL UNIQUE|Mantener identificador de correlación independiente de la nueva PK.|
|id de red_devices, red_detections, red_alerts, red_alert_deliveries, citizen_reports y sigra_alert_decisions|legacy_id BIGINT UNSIGNED NOT NULL UNIQUE en cada tabla|Mantener valor exacto sin autoincremento. Para nuevas altas durante la convivencia, reservar valores compatibles bajo exclusión mutua por tabla y verificar unicidad.|

En cada entidad crear id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY sin AUTO_INCREMENT. Las seis FK tienen el mismo tipo y collation. Validar el patrón ^[0-9A-F]{13}$ mediante CHECK y en servidor. Generar únicamente con helper central basado en random_bytes(7), codificación hexadecimal en mayúsculas y primeros 13 caracteres. Máximo tres intentos en caso de colisión comprobada de la nueva PK. Cualquier otro conflicto conserva su tratamiento de negocio. Prohibir cambios de PK.

Conservar created_at y updated_at existentes. Añadir los ausentes como DATETIME NULL para no atribuir fechas ficticias al historial. Registrar tiempos nuevos en UTC. No modificar los tiempos de los fenómenos, unidades en milisegundos, campos de evidencia ni identificadores externos source_id, candidate_id, UUID o HMAC. No deducir FK de estos campos.

## Índices y eliminación

Reproducir los 38 índices del origen, sustituyendo cada PK por id y traduciendo columnas en el mismo orden. Añadir los ocho UNIQUE de equivalencia. Las seis FK ya cuentan con índices simples o como primer componente de índices compuestos. Mantener UNIQUE(red_device_id, detected_at_ms), UNIQUE(red_alert_id, red_device_id) y UNIQUE(source, source_id), incluido el tratamiento de NULL. Verificar 46 índices en total, sin duplicados implícitos.

Aplicar ON UPDATE RESTRICT y ON DELETE RESTRICT a las seis FK. Mantener desactivación de dispositivos y cancelación de alertas. Conservar purgas vigentes solo cuando procedan por retención, primero dependientes elegibles y después padres sin referencias. Revisar RedLimpiar, SigraDbOptimize, conciliación y limpieza del catálogo antes de activar las FK. No borrar evidencia para resolver huérfanos. Si una regla de retención entra en conflicto con referencias vigentes, detener el lote y documentar el caso.

## Ejecución y aceptación

1. Usar dos esquemas locales aislados, sigra_source_test y sigra_azyron_test. Partir de migraciones vigentes y datos sintéticos para validar instalación limpia. Una copia autorizada del origen será necesaria para certificar datos instalados. No usar las credenciales del proyecto.
2. Con escritores suspendidos, asignar identificadores por entidad y clave anterior. Insertar eventos sin alias inicialmente y resolverlos antes de publicar el lote. Copiar dispositivos, alertas y después dependientes. Mantener el origen intacto. Reanudar por equivalencias existentes.
3. Exigir igualdad fila a fila al invertir equivalencias, cero referencias perdidas, paridad de claves públicas, conteos y evidencia. Probar restauración y reversión del delta antes del corte. No habilitar nuevos escritores hasta asegurar equivalencia de cada alta.
4. Verificar el esquema físico antes del código MVC. Proponer despacho protegido compartido en BaseController mediante inclusión interna de index.php de una lista fija, con respuesta ResponseInterface obligatoria. Conservar rutas públicas y formatos, denegar operaciones nuevas por defecto y mantener tareas CLI, páginas e idioma como infraestructura. No exponer procesadores. Conservar utilidades compartidas de integración sin delegarles escrituras de negocio.
5. Validar localmente los contratos y el auditor del [plan](MIGRATION_PLAN.md). El despliegue queda fuera de esta aprobación.

## Resultado de la comprobación preliminar

Diseño aprobado para implementación local. Ver IMPLEMENTATION_REPORT.md para la validación física. El [contraste real y las 46 firmas de índice](SOURCE_DDL.md) reemplazan la hipótesis de que el origen local ya contenía las ocho tablas. En sigra_test se observaron 5 tablas funcionales, 79 columnas y 26 índices. El historial de código agrega 3 tablas, 28 columnas y 12 índices. El objetivo incorpora 8 índices de equivalencia y mantiene las seis relaciones del diagrama. La instancia de prueba actual no equivale a una copia completa del origen configurado.

Aplicar la [matriz de permisos y ciclos](ACCESS_MATRIX.md) y el [plan actualizado](MIGRATION_PLAN.md). Mantener exactamente 8 tablas funcionales, 8 modelos individuales, 8 controladores, 8 directorios principales, 40 directorios de operación, 200 archivos de vistas, 40 permisos y 216 archivos MVC. No contar migrations, plantillas comunes ni CLI como entidades. La exclusión de infraestructura y el despacho se aplican únicamente al prototipo local.

## DDL íntegro propuesto

El bloque es la referencia versionable. La copia local TARGET_SCHEMA.sql está excluida por la regla existente *.sql. No ejecutar sobre la instalación de origen. Dialecto de referencia MariaDB 10.4.32 local. Se especifica DEFAULT NULL en campos opcionales, los obligatorios sin DEFAULT requieren valor explícito. Los 14 CHECK validan las ocho claves y seis referencias, sin imponer valores de negocio ajenos al origen. Inmutabilidad, ciclos de alias, permisos, retención, concordancia de UUID y transición de estados exigen validación transaccional fuera del DDL. Comprobar comportamiento del motor y modo estricto antes de aprobar uso fuera del entorno local.

~~~sql
CREATE TABLE seismic_events (
  id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  external_id VARCHAR(24) NOT NULL,
  occurred_at DATETIME NOT NULL,
  latitude DECIMAL(9,6) NOT NULL,
  longitude DECIMAL(9,6) NOT NULL,
  magnitude DECIMAL(3,1) NOT NULL,
  depth_km DECIMAL(6,2) NOT NULL DEFAULT 0,
  location VARCHAR(150) NOT NULL,
  source VARCHAR(20) NOT NULL DEFAULT 'SGC',
  status VARCHAR(20) NOT NULL DEFAULT 'automatico',
  sgc_metadata TEXT NULL DEFAULT NULL,
  created_at DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  citizen_reports_count INT UNSIGNED NOT NULL DEFAULT 0,
  canonical_seismic_event_id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY seismic_events_time_idx (occurred_at),
  KEY seismic_events_source_time_idx (source, occurred_at),
  KEY seismic_events_time_magnitude_idx (occurred_at, magnitude),
  KEY seismic_events_magnitude_idx (magnitude),
  KEY seismic_events_canonical_idx (canonical_seismic_event_id),
  UNIQUE KEY uq_seismic_events_external_id (external_id),
  CONSTRAINT ck_seismic_events_id CHECK (id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT ck_seismic_events_canonical_seismic_event_id CHECK (canonical_seismic_event_id IS NULL OR canonical_seismic_event_id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT fk_seismic_events_canonical_seismic_event_id FOREIGN KEY (canonical_seismic_event_id) REFERENCES seismic_events (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE red_devices (
  id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  legacy_id BIGINT(20) UNSIGNED NOT NULL,
  device_uuid VARCHAR(64) NOT NULL,
  device_token_hash CHAR(64) NOT NULL,
  platform VARCHAR(20) NOT NULL DEFAULT 'android',
  manufacturer VARCHAR(80) NULL DEFAULT NULL,
  model VARCHAR(120) NULL DEFAULT NULL,
  os_version VARCHAR(30) NULL DEFAULT NULL,
  app_version VARCHAR(30) NULL DEFAULT NULL,
  fcm_token VARCHAR(255) NULL DEFAULT NULL,
  latitude DECIMAL(9,6) NULL DEFAULT NULL,
  longitude DECIMAL(9,6) NULL DEFAULT NULL,
  location_accuracy_m FLOAT NULL DEFAULT NULL,
  location_updated_at DATETIME NULL DEFAULT NULL,
  monitoring_enabled TINYINT(1) NOT NULL DEFAULT 0,
  notifications_enabled TINYINT(1) NOT NULL DEFAULT 1,
  alert_radius_km SMALLINT(5) UNSIGNED NOT NULL DEFAULT 250,
  min_magnitude DECIMAL(3,1) NOT NULL DEFAULT 3.0,
  battery_level TINYINT(3) UNSIGNED NULL DEFAULT NULL,
  last_seen_at DATETIME NULL DEFAULT NULL,
  last_detection_at DATETIME NULL DEFAULT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'active',
  created_at DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY red_devices_uuid_unique (device_uuid),
  UNIQUE KEY red_devices_token_unique (device_token_hash),
  KEY red_devices_online_idx (status, last_seen_at),
  KEY red_devices_candidates_idx (status, notifications_enabled, last_seen_at),
  KEY red_devices_updated_idx (updated_at),
  UNIQUE KEY uq_red_devices_legacy_id (legacy_id),
  CONSTRAINT ck_red_devices_id CHECK (id REGEXP '^[0-9A-F]{13}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE red_alerts (
  id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  legacy_id BIGINT(20) UNSIGNED NOT NULL,
  alert_uuid CHAR(36) NOT NULL,
  source VARCHAR(16) NOT NULL DEFAULT 'crowd',
  source_id VARCHAR(64) NULL DEFAULT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'active',
  latitude DECIMAL(9,6) NOT NULL,
  longitude DECIMAL(9,6) NOT NULL,
  depth_km DECIMAL(6,2) NOT NULL DEFAULT 10.0,
  magnitude_estimated DECIMAL(3,1) NOT NULL,
  confidence DECIMAL(4,3) NOT NULL DEFAULT 0.500,
  detection_count INT(10) UNSIGNED NOT NULL DEFAULT 0,
  device_count INT(10) UNSIGNED NOT NULL DEFAULT 0,
  radius_km DECIMAL(6,1) NOT NULL DEFAULT 100.0,
  origin_time_ms BIGINT(20) UNSIGNED NULL DEFAULT NULL,
  expires_at DATETIME NOT NULL,
  details TEXT NULL DEFAULT NULL,
  created_at DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY red_alerts_uuid_unique (alert_uuid),
  UNIQUE KEY red_alerts_source_unique (source, source_id),
  KEY red_alerts_status_expires_idx (status, expires_at),
  KEY red_alerts_source_created_idx (source, created_at),
  KEY red_alerts_created_idx (created_at),
  KEY red_alerts_expires_idx (expires_at),
  UNIQUE KEY uq_red_alerts_legacy_id (legacy_id),
  CONSTRAINT ck_red_alerts_id CHECK (id REGEXP '^[0-9A-F]{13}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE red_detections (
  id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  legacy_id BIGINT(20) UNSIGNED NOT NULL,
  red_device_id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  device_uuid VARCHAR(64) NOT NULL,
  detected_at_ms BIGINT(20) UNSIGNED NOT NULL,
  received_at_ms BIGINT(20) UNSIGNED NOT NULL,
  latitude DECIMAL(9,6) NOT NULL,
  longitude DECIMAL(9,6) NOT NULL,
  accuracy_m FLOAT NULL DEFAULT NULL,
  sta_lta_ratio FLOAT NULL DEFAULT NULL,
  peak_accel_mps2 FLOAT NULL DEFAULT NULL,
  dominant_freq_hz FLOAT NULL DEFAULT NULL,
  duration_ms INT(10) UNSIGNED NULL DEFAULT NULL,
  confidence DECIMAL(4,3) NOT NULL DEFAULT 0.500,
  red_alert_id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY red_detections_device_time_unique (red_device_id, detected_at_ms),
  KEY red_detections_time_idx (detected_at_ms),
  KEY red_detections_cluster_idx (red_alert_id),
  UNIQUE KEY uq_red_detections_legacy_id (legacy_id),
  CONSTRAINT ck_red_detections_id CHECK (id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT ck_red_detections_red_device_id CHECK (red_device_id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT ck_red_detections_red_alert_id CHECK (red_alert_id IS NULL OR red_alert_id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT fk_red_detections_red_device_id FOREIGN KEY (red_device_id) REFERENCES red_devices (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_red_detections_red_alert_id FOREIGN KEY (red_alert_id) REFERENCES red_alerts (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE red_alert_deliveries (
  id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  legacy_id BIGINT(20) UNSIGNED NOT NULL,
  red_alert_id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  red_device_id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  distance_km DECIMAL(6,1) NOT NULL,
  seconds_to_s_wave DECIMAL(6,1) NULL DEFAULT NULL,
  channel VARCHAR(10) NOT NULL DEFAULT 'poll',
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  sent_at DATETIME NULL DEFAULT NULL,
  seen_at DATETIME NULL DEFAULT NULL,
  error_message VARCHAR(255) NULL DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY red_deliveries_unique (red_alert_id, red_device_id),
  KEY red_deliveries_device_idx (red_device_id, created_at),
  KEY red_deliveries_created_idx (created_at),
  UNIQUE KEY uq_red_alert_deliveries_legacy_id (legacy_id),
  CONSTRAINT ck_red_alert_deliveries_id CHECK (id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT ck_red_alert_deliveries_red_alert_id CHECK (red_alert_id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT ck_red_alert_deliveries_red_device_id CHECK (red_device_id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT fk_red_alert_deliveries_red_alert_id FOREIGN KEY (red_alert_id) REFERENCES red_alerts (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_red_alert_deliveries_red_device_id FOREIGN KEY (red_device_id) REFERENCES red_devices (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE citizen_reports (
  id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  legacy_id BIGINT UNSIGNED NOT NULL,
  reported_at DATETIME NOT NULL,
  latitude DECIMAL(9,6) NOT NULL,
  longitude DECIMAL(9,6) NOT NULL,
  felt_intensity DECIMAL(3,1) NOT NULL,
  place VARCHAR(150) NOT NULL,
  reporter_key CHAR(64) NOT NULL,
  network_key CHAR(64) NOT NULL,
  seismic_event_id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL,
  consent_version VARCHAR(32) NULL DEFAULT NULL,
  consent_at DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_citizen_reports_1 (status, reported_at),
  KEY idx_citizen_reports_2 (seismic_event_id),
  KEY idx_citizen_reports_3 (created_at),
  KEY idx_citizen_reports_4 (reporter_key, created_at),
  KEY idx_citizen_reports_5 (network_key, created_at),
  UNIQUE KEY uq_citizen_reports_legacy_id (legacy_id),
  CONSTRAINT ck_citizen_reports_id CHECK (id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT ck_citizen_reports_seismic_event_id CHECK (seismic_event_id IS NULL OR seismic_event_id REGEXP '^[0-9A-F]{13}$'),
  CONSTRAINT fk_citizen_reports_seismic_event_id FOREIGN KEY (seismic_event_id) REFERENCES seismic_events (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE sigra_ingestion_batches (
  id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  batch_id CHAR(32) NOT NULL,
  started_at_utc DATETIME NOT NULL,
  finished_at_utc DATETIME NOT NULL,
  duration_ms INT UNSIGNED NOT NULL,
  saved_count INT UNSIGNED NOT NULL,
  summary TEXT NOT NULL,
  created_at DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_sigra_ingestion_batches_1 (started_at_utc),
  UNIQUE KEY uq_sigra_ingestion_batches_batch_id (batch_id),
  CONSTRAINT ck_sigra_ingestion_batches_id CHECK (id REGEXP '^[0-9A-F]{13}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE sigra_alert_decisions (
  id CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  legacy_id BIGINT UNSIGNED NOT NULL,
  candidate_id VARCHAR(64) NOT NULL,
  state VARCHAR(24) NOT NULL,
  algorithm_version VARCHAR(32) NOT NULL,
  reason VARCHAR(160) NOT NULL,
  evidence TEXT NOT NULL,
  recorded_at_utc DATETIME NOT NULL,
  created_at DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_sigra_alert_decisions_1 (candidate_id, recorded_at_utc),
  KEY idx_sigra_alert_decisions_2 (recorded_at_utc),
  UNIQUE KEY uq_sigra_alert_decisions_legacy_id (legacy_id),
  CONSTRAINT ck_sigra_alert_decisions_id CHECK (id REGEXP '^[0-9A-F]{13}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
~~~
