<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alert_deliveries.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    $alerts=new \App\Models\RedAlerts();
    $alerta=$alerts->find((int)$input['id']);
    if (!$alerta || $alerta['alert_uuid']!==$input['alert_uuid'] || $alerta['status']!=='active') return null;
    $config=config(\Config\Red::class);
    $devices=new \App\Models\RedDevices();
    $deliveries=new \App\Models\RedAlertDeliveries();
    $fusion=sigraFusion();
    $push=new \App\Libraries\FcmService($config);
    $textoPush=static function(array $alerta,float $distancia,float $eta): string {
        $magnitud = number_format((float) $alerta['magnitude_estimated'], 1, '.', '');
        $distanciaTexto = number_format($distancia, 0, '.', '');

        if ($eta > 0) {
            return sprintf('M%.1f estimada a %s km. Onda S en ~%d s. Protege tu cabeza y aléjate de ventanas.', $magnitud, $distanciaTexto, (int) round($eta));
        }

        return sprintf('M%.1f estimada a %s km. La onda S ya está llegando. Agáchate, cúbrete y sujétate.', $magnitud, $distanciaTexto);
    };
    $candidatos = $devices->candidatosParaAlerta((float) $alerta['magnitude_estimated'], $config->deviceOnlineMinutes);
    $fcm = $push;
    $ahoraMs = (int)round(microtime(true)*1000);
    $enviados = 0;

    foreach ($candidatos as $dispositivo) {
        $distancia = \App\Libraries\GeoDistance::km(
            (float) $alerta['latitude'],
            (float) $alerta['longitude'],
            (float) $dispositivo['latitude'],
            (float) $dispositivo['longitude'],
        );

        $radio = min((float) $alerta['radius_km'], (float) $dispositivo['alert_radius_km']);
        if ($distancia > $radio) {
            continue;
        }

        $existente = $deliveries->findDelivery((int) $alerta['id'], (int) $dispositivo['id']);
        if ($existente !== null) {
            continue;
        }

        $eta = $fusion->segundosHastaOndaS((int) ($alerta['origin_time_ms'] ?? $ahoraMs), $distancia, $ahoraMs);
        $deliveryId = (int) \azyronPersist($deliveries,'insert', [
            'alert_id' => (int) $alerta['id'],
            'device_id' => (int) $dispositivo['id'],
            'distance_km' => round($distancia, 1),
            'seconds_to_s_wave' => $eta,
            'channel' => 'poll',
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s', time()),
        ]);

        if ($enviados >= 200) {
            continue;
        }

        $token = (string) ($dispositivo['fcm_token'] ?? '');
        if ($token === '' || ! $fcm->estaConfigurado()) {
            continue;
        }

        $ok = $fcm->enviar(
            $token,
            sprintf('SIGRA · Sismo estimado M%.1f', (float) $alerta['magnitude_estimated']),
            $textoPush($alerta, $distancia, $eta),
            [
                'type' => 'seismic_alert',
                'alert_uuid' => (string) $alerta['alert_uuid'],
                'magnitude' => (float) $alerta['magnitude_estimated'],
                'latitude' => (float) $alerta['latitude'],
                'longitude' => (float) $alerta['longitude'],
                'distance_km' => round($distancia, 1),
                'seconds_to_s_wave' => $eta,
                'severity' => $fusion->nivelAlerta((float) $alerta['magnitude_estimated']),
            ],
        );

        \azyronPersist($deliveries,'update', $deliveryId, [
            'channel' => 'push',
            'status' => $ok ? 'sent' : 'failed',
            'sent_at' => $ok ? date('Y-m-d H:i:s', time()) : null,
            'error_message' => $ok ? null : 'FCM no pudo entregar el mensaje.',
        ]);
        $enviados++;
    }
    return null;
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'insert' => $owner->insert(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
return require __DIR__.'/deny.php';
