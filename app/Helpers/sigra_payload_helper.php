<?php
declare(strict_types=1);
defined('APPPATH') || exit;
function sigraNumber(mixed $valor): ?float
{
    if (is_int($valor) || is_float($valor)) {
        return (float) $valor;
    }
    if (is_string($valor) && is_numeric($valor)) {
        return (float) $valor;
    }

    return null;
}

function sigraDetectionMs(mixed $valor): ?int
{
    if (is_int($valor) || is_float($valor)) {
        return (int) $valor;
    }
    if (is_string($valor) && is_numeric($valor)) {
        return (int) $valor;
    }
    if (is_string($valor) && $valor !== '') {
        $timestamp = strtotime($valor);

        return $timestamp === false ? null : $timestamp * 1000;
    }

    return null;
}

function sigraLocation(array &$datos,array $payload): void
{
    $lat = sigraNumber($payload['latitude'] ?? $payload['lat'] ?? null);
    $lng = sigraNumber($payload['longitude'] ?? $payload['lng'] ?? null);

    if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return;
    }

    $datos['latitude'] = $lat;
    $datos['longitude'] = $lng;
    $datos['location_accuracy_m'] = sigraNumber($payload['accuracy_m'] ?? null);
    $datos['location_updated_at'] = date('Y-m-d H:i:s', time());
}

function sigraOptionalText(mixed $valor,int $maximo): ?string
{
    if ($valor === null) {
        return null;
    }
    $texto = trim((string) $valor);

    return $texto === '' ? null : substr($texto, 0, $maximo);
}

function sigraUuid(): string
{
    $datos = random_bytes(16);
    $datos[6] = chr((ord($datos[6]) & 0x0f) | 0x40);
    $datos[8] = chr((ord($datos[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($datos), 4));
}

function sigraPublicConfig(): array
{
    $config=config(\Config\Red::class);
    $sigra=config(\Config\Sigra::class);
    return [
        'status' => 'ok',
        'network' => 'SIGRA Red de teléfonos',
        'version' => $sigra->version,
        'api_version' => $sigra->apiVersion,
        'min_devices' => $config->minDevices,
        'cluster_window_seconds' => $config->clusterWindowSeconds,
        'cluster_radius_km' => $config->clusterRadiusKm,
        'min_alert_magnitude' => $config->minAlertMagnitude,
        'min_alert_confidence' => $config->minAlertConfidence,
        'min_detection_confidence' => $config->minDetectionConfidence,
        'p_wave_velocity_km_s' => $config->pWaveVelocityKmS,
        's_wave_velocity_km_s' => $config->sWaveVelocityKmS,
        'poll_seconds' => 5,
        'heartbeat_seconds' => 30,
        'fcm_enabled' => $config->fcmEnabled,
        'apk_url' => $config->apkUrl,
        'disclaimer' => 'Estimación experimental. No sustituye al SGC ni a los sistemas oficiales de alerta temprana.',
        'server_time_ms' => (int)round(microtime(true)*1000),
    ];
}

function sigraFusion(): \App\Libraries\PwaveFusion
{
    $config=config(\Config\Red::class);
    return new \App\Libraries\PwaveFusion($config->pWaveVelocityKmS,$config->sWaveVelocityKmS,$config->defaultDepthKm);
}

function sigraDeviceData(array $dispositivo): array
{
    return [
        'id' => (int) $dispositivo['id'],
        'device_uuid' => (string) $dispositivo['device_uuid'],
        'platform' => (string) $dispositivo['platform'],
        'model' => $dispositivo['model'],
        'monitoring_enabled' => (bool) $dispositivo['monitoring_enabled'],
        'notifications_enabled' => (bool) $dispositivo['notifications_enabled'],
        'alert_radius_km' => (int) $dispositivo['alert_radius_km'],
        'min_magnitude' => (float) $dispositivo['min_magnitude'],
        'last_seen_at' => $dispositivo['last_seen_at'],
    ];
}

function sigraAlertData(array $alerta, ?float $latUsuario=null, ?float $lngUsuario=null): array
{
    $config=config(\Config\Red::class);
    $fusion=sigraFusion();
    $lat = (float) $alerta['latitude'];
    $lng = (float) $alerta['longitude'];
    $magnitud = (float) $alerta['magnitude_estimated'];
    $distancia = ($latUsuario !== null && $lngUsuario !== null)
        ? \App\Libraries\GeoDistance::km($latUsuario, $lngUsuario, $lat, $lng)
        : null;
    $origin = (int) ($alerta['origin_time_ms'] ?? (strtotime((string) $alerta['created_at']) * 1000));

    return [
        'db_id' => (int) ($alerta['id'] ?? 0),
        'uuid' => (string) ($alerta['alert_uuid'] ?? ''),
        'source' => (string) ($alerta['source'] ?? 'crowd'),
        'status' => (string) ($alerta['status'] ?? 'active'),
        'magnitude' => $magnitud,
        'latitude' => $lat,
        'longitude' => $lng,
        'depth_km' => (float) ($alerta['depth_km'] ?? $config->defaultDepthKm),
        'radius_km' => (float) ($alerta['radius_km'] ?? 0),
        'confidence' => (float) ($alerta['confidence'] ?? 0),
        'detection_count' => (int) ($alerta['detection_count'] ?? 0),
        'device_count' => (int) ($alerta['device_count'] ?? 0),
        'origin_time_ms' => $origin,
        'origin_time' => date('c', intdiv(max(0, $origin), 1000)),
        'created_at' => (string) ($alerta['created_at'] ?? ''),
        'expires_at' => (string) ($alerta['expires_at'] ?? ''),
        'distance_km' => $distancia !== null ? round($distancia, 1) : null,
        'seconds_to_s_wave' => $distancia !== null
            ? $fusion->segundosHastaOndaS($origin, $distancia, (int)round(microtime(true)*1000))
            : null,
        'severity' => $fusion->nivelAlerta($magnitud),
        'estimated' => true,
        'disclaimer' => 'Estimación experimental de SIGRA. No sustituye a las autoridades.',
    ];
}


function sigraDecision(string $id,string $state,string $reason,array $evidence): void
{
    \azyronPersist(new \App\Models\SigraAlertDecisions(),'record', ['candidate_id' => $id, 'state' => $state,
        'algorithm_version' => 'sta-lta-tdoa-v1', 'reason' => $reason,
        'evidence' => json_encode($evidence, JSON_THROW_ON_ERROR),
        'recorded_at_utc' => service('sigraClock')->now()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')]);
}
