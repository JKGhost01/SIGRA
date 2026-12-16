<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alerts.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    $alerts=new \App\Models\RedAlerts();
    $transactions=sigraTransaction();
    $config=config(\Config\Red::class);
    $fusion=sigraFusion();
    $detections=new \App\Models\RedDetections();
    $create=static function ( array $origen, float $magnitud, float $confianza, int $detecciones, int $dispositivos, string $source, string $sourceId, array $details, ) use ($config,$fusion,$transactions,$alerts): array {
        $radio = $fusion->radioAlertaKm(
            $magnitud,
            $config->alertRadiusBaseKm,
            $config->alertRadiusPerMagnitudeKm,
            $config->alertMaxRadiusKm,
        );

        $uuid = sigraUuid();
        $datos = [
            'alert_uuid' => $uuid,
            'source' => $source,
            'source_id' => $sourceId !== '' ? $sourceId : null,
            'status' => 'active',
            'latitude' => $origen['lat'],
            'longitude' => $origen['lng'],
            'depth_km' => (float) ($details['depth_km'] ?? $config->defaultDepthKm),
            'magnitude_estimated' => round($magnitud, 1),
            'confidence' => round($confianza, 3),
            'detection_count' => $detecciones,
            'device_count' => $dispositivos,
            'radius_km' => $radio,
            'origin_time_ms' => $origen['origin_time_ms'],
            'expires_at' => date('Y-m-d H:i:s', time() + ($config->alertTtlMinutes * 60)),
            'details' => json_encode($details + [
                'algorithm' => 'STA/LTA + TDOA',
                'p_wave_velocity_km_s' => $config->pWaveVelocityKmS,
                's_wave_velocity_km_s' => $config->sWaveVelocityKmS,
                'residual_s' => $origen['residual_s'] ?? null,
                'uncertainty_km' => $origen['uncertainty_km'] ?? null,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];

        $alerta = $transactions->run(function () use ($alerts,$datos, $source, $magnitud, $confianza, $dispositivos, $detecciones): array {
            $id = (int) \azyronPersist($alerts,'insert', $datos);
            $alerta = $alerts->find($id);
            if (! is_array($alerta)) {
                throw new \App\Libraries\OperationRejected('No fue posible crear la alerta.', 500);
            }

            sigraDecision('alert:' . $alerta['alert_uuid'], 'confirmed_by_policy',
                $source === 'sgc' ? 'official_source_notification' : 'experimental_thresholds_met',
                ['source' => $source, 'magnitude' => $magnitud, 'confidence' => $confianza,
                    'devices' => $dispositivos, 'detections' => $detecciones]);
            return $alerta;
        });
        azyronTask('deliver',$alerta);

        return $alerta;
    };
    if ($job==='official') {
        $evento=$input;
        if (!$config->alertingEnabled) return null;
        $magnitud = (float) ($evento['magnitud'] ?? 0);
        if ($magnitud < $config->minAlertMagnitude) {
            return null;
        }

        $sourceId = (string) ($evento['id'] ?? $evento['source_id'] ?? '');
        if ($sourceId === '') {
            return null;
        }

        $existente = $alerts->buscarPorSource('sgc', $sourceId);
        if ($existente !== null) {
            return $existente;
        }

        $lat = (float) ($evento['latitud'] ?? 0);
        $lng = (float) ($evento['longitud'] ?? 0);
        $origenMs = (int) (strtotime((string) ($evento['fecha_hora'] ?? 'now')) * 1000);

        $origen = [
            'lat' => $lat,
            'lng' => $lng,
            'origin_time_ms' => $origenMs,
            'residual_s' => 0.0,
            'uncertainty_km' => 0.0,
            'detection_count' => 0,
            'device_count' => 0,
        ];

        return $create(
            $origen,
            $magnitud,
        1.0,
            0,
            0,
            'sgc',
            $sourceId,
            [
                'official' => true,
                'agency' => 'SGC',
                'location' => (string) ($evento['ubicacion'] ?? ''),
                'depth_km' => (float) ($evento['profundidad'] ?? 0),
            ],
        );
    }
    $semilla=$input;
    $candidateId = 'detection:' . (string) ($semilla['id'] ?? hash('sha256', json_encode($semilla)));
    if (!$config->alertingEnabled) {
        sigraDecision($candidateId, 'rejected', 'kill_switch', []);
        return ['event' => null, 'alert' => null, 'message' => 'La publicación de alertas está desactivada.'];
    }
    $tiempoMs = (int) $semilla['detected_at_ms'];
    $ventanaMs = $config->clusterWindowSeconds * 1000;
    $recientes = $detections->recientes($tiempoMs - $ventanaMs, $tiempoMs + $ventanaMs);
    $semilla = [
        'lat' => (float) $semilla['latitude'],
        'lng' => (float) $semilla['longitude'],
        'detected_at_ms' => $tiempoMs,
        'device_uuid' => (string) $semilla['device_uuid'],
    ];

    $grupo = $fusion->agrupar(
        $recientes,
        $semilla,
        $config->clusterWindowSeconds,
        $config->clusterRadiusKm,
    );

    $dispositivos = [];
    foreach ($grupo as $deteccion) {
        $dispositivos[(string) $deteccion['device_uuid']] = true;
    }

    if (count($dispositivos) < $config->minDevices) {
        sigraDecision($candidateId, 'candidate', 'insufficient_devices', ['devices' => count($dispositivos)]);
        return [
            'event' => [
                'devices' => count($dispositivos),
                'needed' => $config->minDevices,
            ],
            'alert' => null,
            'message' => 'Detección registrada. La red necesita más teléfonos para confirmar el evento.',
        ];
    }

    $origen = $fusion->estimarOrigen($grupo);
    if ($origen === null) {
        sigraDecision($candidateId, 'under_review', 'origin_unresolved', []);
        return ['event' => null, 'alert' => null, 'message' => 'No fue posible triangular el origen.'];
    }

    $magnitud = $fusion->estimarMagnitud($grupo, $origen);
    $confianza = $fusion->estimarConfianza($grupo, $origen);

    $resumen = [
        'latitude' => $origen['lat'],
        'longitude' => $origen['lng'],
        'origin_time_ms' => $origen['origin_time_ms'],
        'magnitude' => $magnitud,
        'confidence' => $confianza,
        'devices' => $origen['device_count'],
        'detections' => $origen['detection_count'],
        'residual_s' => $origen['residual_s'],
        'uncertainty_km' => $origen['uncertainty_km'],
    ];

    if ($magnitud < $config->minAlertMagnitude || $confianza < $config->minAlertConfidence) {
        sigraDecision($candidateId, 'rejected', 'below_threshold', $resumen);
        return [
            'event' => $resumen,
            'alert' => null,
            'message' => 'Evento fusionado por debajo del umbral de alerta.',
        ];
    }

    sigraDecision($candidateId, 'confirmed_by_policy', 'experimental_thresholds_met', $resumen);
    $existente = $alerts->recienteCercana($origen['lat'], $origen['lng'], 100.0, 120);
    if ($existente !== null && $existente['status'] === 'active') {
        \azyronPersist($alerts,'update', (int) $existente['id'], [
            'magnitude_estimated' => max((float) $existente['magnitude_estimated'], $magnitud),
            'confidence' => max((float) $existente['confidence'], $confianza),
            'detection_count' => (int) $existente['detection_count'] + $origen['detection_count'],
            'device_count' => max((int) $existente['device_count'], $origen['device_count']),
            'expires_at' => date('Y-m-d H:i:s', time() + ($config->alertTtlMinutes * 60)),
        ]);
        $existente = $alerts->find((int) $existente['id']);

        return [
            'event' => $resumen,
            'alert' => is_array($existente) ? sigraAlertData($existente) : null,
            'message' => 'Evento actualizado en una alerta existente.',
        ];
    }

    $alerta = $create($origen, $magnitud, $confianza, $origen['detection_count'], $origen['device_count'], 'crowd', '', $resumen);

    $ids = [];
    foreach ($grupo as $deteccion) {
        if (! empty($deteccion['id'])) {
            $ids[] = (int) $deteccion['id'];
        }
    }
    if ($ids !== []) {
        \azyronPersist($detections,'assignCluster', $ids, (int) $alerta['id']);
    }

    return [
        'event' => $resumen,
        'alert' => sigraAlertData($alerta),
        'message' => 'Evento confirmado por la red de teléfonos.',
    ];
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'insert' => $owner->insert(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
return require __DIR__.'/deny.php';
