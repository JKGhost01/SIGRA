# Contraste con el origen local · 16 de diciembre de 2026

MariaDB 10.4.32 en loopback, puerto 3306. Se consultó sigra_test, única base SIGRA identificada en la instancia local. El nombre configurado en .env es distinto. No se da por equivalente al entorno desplegado. Consultas de solo lectura con START TRANSACTION READ ONLY y ROLLBACK. Se revisaron SHOW TABLES, SHOW CREATE TABLE, information_schema.STATISTICS y TRIGGERS, migraciones aplicadas y agregados sin copiar filas.

Solo consta 20261104000001 CreateSigraSchema. Hay 497 eventos, longitud máxima de id de 14 caracteres, ninguno con el patrón objetivo y ninguno con prefijo SGI. Las cuatro tablas de red están vacías. Cero triggers. migrations tiene una fila y una PK adicional de infraestructura excluida de ambos lados.

## Reconciliación de índices

|Tabla de origen|Físicos|Migraciones completas|Faltan en local|Únicos añadidos|Destino|
|---|---:|---:|---:|---:|---:|
|sismos|5|6|1|1|7|
|red_devices|6|6|0|1|7|
|red_detections|4|4|0|1|5|
|red_alerts|7|7|0|1|8|
|red_alert_deliveries|4|4|0|1|5|
|citizen_reports|0|6|6|1|7|
|sigra_ingestion_batches|0|2|2|1|3|
|sigra_alert_decisions|0|3|3|1|4|
|**Total**|**26**|**38**|**12**|**8**|**46**|

Se cuenta cada índice compuesto una vez, incluida PRIMARY. Las 26 firmas de los objetos existentes coinciden con el inventario reconstruido por tabla, nombre, unicidad y columnas ordenadas. Ningún índice sobrante. Los nombres idx_* numerados identifican claves sin nombre explícito en Forge, no nombres observados. Los índices de sismos cambian de nombre en destino. Las seis FK tienen índice de soporte por prefijo izquierdo. El [DDL](TARGET_DATABASE.md#ddl-íntegro-propuesto) declara 8 PK, 14 UNIQUE y 24 índices secundarios no únicos. El recuento físico de destino requiere creación futura en esquema aislado.

## Columnas y diferencias

- Se observaron 79 columnas funcionales en cinco tablas. Coinciden los tipos, tamaños, precisión, nulabilidad y valores predeterminados de las columnas comunes tras normalizar la representación de ceros decimales y NULL. Cuatro PK locales son BIGINT UNSIGNED AUTO_INCREMENT. sismos.id es VARCHAR(24). No hay FK ni CHECK declarados. Las cinco tablas usan InnoDB, utf8mb4_general_ci y ROW_FORMAT DYNAMIC.
- Faltan citizen_reports_count y canonical_event_id en sismos y las 26 columnas de las tres tablas ausentes, incluidas consent_version y consent_at. Las cinco versiones posteriores no constan. No asumir que las coordenadas USGS ya se repararon ni que no existe evidencia en otra instalación. Verificar marcador y procedencia antes de cualquier transformación.
- Las migraciones describen 107 columnas. El objetivo suma ocho claves de equivalencia respecto del reemplazo de PK y siete fechas técnicas, para 122 columnas. Conserva separadas las identidades de eventos y lotes. Los datos inexistentes no se pueden reconstruir de esta muestra. Comparar el origen autorizado completo antes de un corte.
- Ninguna tabla se creó durante esta comprobación. La correspondencia de los 12 índices ausentes proviene de la revisión de migraciones, sin ensayo de su aplicación.

## Detalle por clave

|Tabla|Índice original o etiqueta de diseño|En sigra_test|Declaración objetivo|
|---|---|---|---|
|sismos|PRIMARY (id)|Coincide|PRIMARY KEY (id)|
|sismos|sismos_fecha_idx (fecha_hora)|Coincide|KEY seismic_events_time_idx (occurred_at)|
|sismos|sismos_fuente_fecha_idx (fuente, fecha_hora)|Coincide|KEY seismic_events_source_time_idx (source, occurred_at)|
|sismos|sismos_fecha_mag_idx (fecha_hora, magnitud)|Coincide|KEY seismic_events_time_magnitude_idx (occurred_at, magnitude)|
|sismos|sismos_mag_idx (magnitud)|Coincide|KEY seismic_events_magnitude_idx (magnitude)|
|sismos|sismos_canonical_idx (canonical_event_id)|Ausente|KEY seismic_events_canonical_idx (canonical_seismic_event_id)|
|sismos|—|Nuevo|UNIQUE KEY uq_seismic_events_external_id (external_id)|
|red_devices|PRIMARY (id)|Coincide|PRIMARY KEY (id)|
|red_devices|red_devices_uuid_unique (device_uuid)|Coincide|UNIQUE KEY red_devices_uuid_unique (device_uuid)|
|red_devices|red_devices_token_unique (device_token_hash)|Coincide|UNIQUE KEY red_devices_token_unique (device_token_hash)|
|red_devices|red_devices_online_idx (status, last_seen_at)|Coincide|KEY red_devices_online_idx (status, last_seen_at)|
|red_devices|red_devices_candidates_idx (status, notifications_enabled, last_seen_at)|Coincide|KEY red_devices_candidates_idx (status, notifications_enabled, last_seen_at)|
|red_devices|red_devices_updated_idx (updated_at)|Coincide|KEY red_devices_updated_idx (updated_at)|
|red_devices|—|Nuevo|UNIQUE KEY uq_red_devices_legacy_id (legacy_id)|
|red_alerts|PRIMARY (id)|Coincide|PRIMARY KEY (id)|
|red_alerts|red_alerts_uuid_unique (alert_uuid)|Coincide|UNIQUE KEY red_alerts_uuid_unique (alert_uuid)|
|red_alerts|red_alerts_source_unique (source, source_id)|Coincide|UNIQUE KEY red_alerts_source_unique (source, source_id)|
|red_alerts|red_alerts_status_expires_idx (status, expires_at)|Coincide|KEY red_alerts_status_expires_idx (status, expires_at)|
|red_alerts|red_alerts_source_created_idx (source, created_at)|Coincide|KEY red_alerts_source_created_idx (source, created_at)|
|red_alerts|red_alerts_created_idx (created_at)|Coincide|KEY red_alerts_created_idx (created_at)|
|red_alerts|red_alerts_expires_idx (expires_at)|Coincide|KEY red_alerts_expires_idx (expires_at)|
|red_alerts|—|Nuevo|UNIQUE KEY uq_red_alerts_legacy_id (legacy_id)|
|red_detections|PRIMARY (id)|Coincide|PRIMARY KEY (id)|
|red_detections|red_detections_device_time_unique (device_id, detected_at_ms)|Coincide|UNIQUE KEY red_detections_device_time_unique (red_device_id, detected_at_ms)|
|red_detections|red_detections_time_idx (detected_at_ms)|Coincide|KEY red_detections_time_idx (detected_at_ms)|
|red_detections|red_detections_cluster_idx (cluster_id)|Coincide|KEY red_detections_cluster_idx (red_alert_id)|
|red_detections|—|Nuevo|UNIQUE KEY uq_red_detections_legacy_id (legacy_id)|
|red_alert_deliveries|PRIMARY (id)|Coincide|PRIMARY KEY (id)|
|red_alert_deliveries|red_deliveries_unique (alert_id, device_id)|Coincide|UNIQUE KEY red_deliveries_unique (red_alert_id, red_device_id)|
|red_alert_deliveries|red_deliveries_device_idx (device_id, created_at)|Coincide|KEY red_deliveries_device_idx (red_device_id, created_at)|
|red_alert_deliveries|red_deliveries_created_idx (created_at)|Coincide|KEY red_deliveries_created_idx (created_at)|
|red_alert_deliveries|—|Nuevo|UNIQUE KEY uq_red_alert_deliveries_legacy_id (legacy_id)|
|citizen_reports|PRIMARY (id)|Ausente|PRIMARY KEY (id)|
|citizen_reports|idx_citizen_reports_1 (status, reported_at)|Ausente|KEY idx_citizen_reports_1 (status, reported_at)|
|citizen_reports|idx_citizen_reports_2 (event_id)|Ausente|KEY idx_citizen_reports_2 (seismic_event_id)|
|citizen_reports|idx_citizen_reports_3 (created_at)|Ausente|KEY idx_citizen_reports_3 (created_at)|
|citizen_reports|idx_citizen_reports_4 (reporter_key, created_at)|Ausente|KEY idx_citizen_reports_4 (reporter_key, created_at)|
|citizen_reports|idx_citizen_reports_5 (network_key, created_at)|Ausente|KEY idx_citizen_reports_5 (network_key, created_at)|
|citizen_reports|—|Nuevo|UNIQUE KEY uq_citizen_reports_legacy_id (legacy_id)|
|sigra_ingestion_batches|PRIMARY (batch_id)|Ausente|PRIMARY KEY (id)|
|sigra_ingestion_batches|idx_sigra_ingestion_batches_1 (started_at_utc)|Ausente|KEY idx_sigra_ingestion_batches_1 (started_at_utc)|
|sigra_ingestion_batches|—|Nuevo|UNIQUE KEY uq_sigra_ingestion_batches_batch_id (batch_id)|
|sigra_alert_decisions|PRIMARY (id)|Ausente|PRIMARY KEY (id)|
|sigra_alert_decisions|idx_sigra_alert_decisions_1 (candidate_id, recorded_at_utc)|Ausente|KEY idx_sigra_alert_decisions_1 (candidate_id, recorded_at_utc)|
|sigra_alert_decisions|idx_sigra_alert_decisions_2 (recorded_at_utc)|Ausente|KEY idx_sigra_alert_decisions_2 (recorded_at_utc)|
|sigra_alert_decisions|—|Nuevo|UNIQUE KEY uq_sigra_alert_decisions_legacy_id (legacy_id)|

## SHOW CREATE TABLE observado

~~~sql
CREATE TABLE `sismos` (
  `id` varchar(24) NOT NULL,
  `fecha_hora` datetime NOT NULL,
  `latitud` decimal(9,6) NOT NULL,
  `longitud` decimal(9,6) NOT NULL,
  `magnitud` decimal(3,1) NOT NULL,
  `profundidad` decimal(6,2) NOT NULL DEFAULT 0.00,
  `ubicacion` varchar(150) NOT NULL,
  `fuente` varchar(20) NOT NULL DEFAULT 'SGC',
  `estado` varchar(20) NOT NULL DEFAULT 'automatico',
  `sgc_metadata` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sismos_fecha_idx` (`fecha_hora`),
  KEY `sismos_fuente_fecha_idx` (`fuente`,`fecha_hora`),
  KEY `sismos_fecha_mag_idx` (`fecha_hora`,`magnitud`),
  KEY `sismos_mag_idx` (`magnitud`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC
CREATE TABLE `red_devices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `device_uuid` varchar(64) NOT NULL,
  `device_token_hash` char(64) NOT NULL,
  `platform` varchar(20) NOT NULL DEFAULT 'android',
  `manufacturer` varchar(80) DEFAULT NULL,
  `model` varchar(120) DEFAULT NULL,
  `os_version` varchar(30) DEFAULT NULL,
  `app_version` varchar(30) DEFAULT NULL,
  `fcm_token` varchar(255) DEFAULT NULL,
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  `location_accuracy_m` float DEFAULT NULL,
  `location_updated_at` datetime DEFAULT NULL,
  `monitoring_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `notifications_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `alert_radius_km` smallint(5) unsigned NOT NULL DEFAULT 250,
  `min_magnitude` decimal(3,1) NOT NULL DEFAULT 3.0,
  `battery_level` tinyint(3) unsigned DEFAULT NULL,
  `last_seen_at` datetime DEFAULT NULL,
  `last_detection_at` datetime DEFAULT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `red_devices_uuid_unique` (`device_uuid`),
  UNIQUE KEY `red_devices_token_unique` (`device_token_hash`),
  KEY `red_devices_online_idx` (`status`,`last_seen_at`),
  KEY `red_devices_candidates_idx` (`status`,`notifications_enabled`,`last_seen_at`),
  KEY `red_devices_updated_idx` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC
CREATE TABLE `red_detections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `device_id` bigint(20) unsigned NOT NULL,
  `device_uuid` varchar(64) NOT NULL,
  `detected_at_ms` bigint(20) unsigned NOT NULL,
  `received_at_ms` bigint(20) unsigned NOT NULL,
  `latitude` decimal(9,6) NOT NULL,
  `longitude` decimal(9,6) NOT NULL,
  `accuracy_m` float DEFAULT NULL,
  `sta_lta_ratio` float DEFAULT NULL,
  `peak_accel_mps2` float DEFAULT NULL,
  `dominant_freq_hz` float DEFAULT NULL,
  `duration_ms` int(10) unsigned DEFAULT NULL,
  `confidence` decimal(4,3) NOT NULL DEFAULT 0.500,
  `cluster_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `red_detections_device_time_unique` (`device_id`,`detected_at_ms`),
  KEY `red_detections_time_idx` (`detected_at_ms`),
  KEY `red_detections_cluster_idx` (`cluster_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC
CREATE TABLE `red_alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `alert_uuid` char(36) NOT NULL,
  `source` varchar(16) NOT NULL DEFAULT 'crowd',
  `source_id` varchar(64) DEFAULT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `latitude` decimal(9,6) NOT NULL,
  `longitude` decimal(9,6) NOT NULL,
  `depth_km` decimal(6,2) NOT NULL DEFAULT 10.00,
  `magnitude_estimated` decimal(3,1) NOT NULL,
  `confidence` decimal(4,3) NOT NULL DEFAULT 0.500,
  `detection_count` int(10) unsigned NOT NULL DEFAULT 0,
  `device_count` int(10) unsigned NOT NULL DEFAULT 0,
  `radius_km` decimal(6,1) NOT NULL DEFAULT 100.0,
  `origin_time_ms` bigint(20) unsigned DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `red_alerts_uuid_unique` (`alert_uuid`),
  UNIQUE KEY `red_alerts_source_unique` (`source`,`source_id`),
  KEY `red_alerts_status_expires_idx` (`status`,`expires_at`),
  KEY `red_alerts_source_created_idx` (`source`,`created_at`),
  KEY `red_alerts_created_idx` (`created_at`),
  KEY `red_alerts_expires_idx` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC
CREATE TABLE `red_alert_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `alert_id` bigint(20) unsigned NOT NULL,
  `device_id` bigint(20) unsigned NOT NULL,
  `distance_km` decimal(6,1) NOT NULL,
  `seconds_to_s_wave` decimal(6,1) DEFAULT NULL,
  `channel` varchar(10) NOT NULL DEFAULT 'poll',
  `status` varchar(10) NOT NULL DEFAULT 'pending',
  `sent_at` datetime DEFAULT NULL,
  `seen_at` datetime DEFAULT NULL,
  `error_message` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `red_deliveries_unique` (`alert_id`,`device_id`),
  KEY `red_deliveries_device_idx` (`device_id`,`created_at`),
  KEY `red_deliveries_created_idx` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC
CREATE TABLE `migrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
~~~
