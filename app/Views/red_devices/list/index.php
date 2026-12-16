<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_devices.list') return require __DIR__.'/deny.php';
if (isset($job)) {
    if ($job!=='statistics' || !\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
} else if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
use App\Libraries\ApiInput;
if (isset($job) || $action==='api-red') {
    [$latUsuario,$lngUsuario]=isset($job)?[null,null]:ApiInput::coordinates($this->request->getGet('lat'),$this->request->getGet('lng'));
    $json=(static function () use ($latUsuario,$lngUsuario) {
        $config=config(\Config\Red::class);
        $devices=new \App\Models\RedDevices();
        $alerts=new \App\Models\RedAlerts();
        $datos=(static function () use ($config,$devices,$alerts) {
            $ttl = max(0, $config->statsCacheSeconds);
            $cache = $ttl > 0 ? cache() : null;
            $clave = 'sigra_red_stats_v1';

            if ($cache !== null) {
                $guardado = $cache->get($clave);
                if (is_array($guardado)) {
                    return $guardado;
                }
            }

            $signals = new \App\Models\RedDetections();
            $ahora = time();
            $onlineDesde = date('Y-m-d H:i:s', $ahora - ($config->deviceOnlineMinutes * 60));
            $desde24 = date('Y-m-d H:i:s', $ahora - 86400);

            [$totalDispositivos,$online,$monitoreando]=(new \App\Models\RedDevices())->activity($onlineDesde);
            $detecciones24=$signals->contarDesde(($ahora-86400)*1000);
            $alerts = $alerts->summary($desde24);
            $alertas24 = $alerts['count']; $ultima = $alerts['last']; $recientes = $alerts['recent'];

            $dispositivos = $devices->activosRecientes($config->deviceOnlineMinutes);
            $puntos = [];
            foreach ($dispositivos as $dispositivo) {
                $puntos[] = [
                    'lat' => round((float) $dispositivo['latitude'], $config->publicDevicePrecision),
                    'lng' => round((float) $dispositivo['longitude'], $config->publicDevicePrecision),
                    'monitoring' => (bool) $dispositivo['monitoring_enabled'],
                ];
            }

            $detecciones=$signals->publicPoints(($ahora-1800)*1000);

            $puntosDeteccion = [];
            foreach ($detecciones as $deteccion) {
                $puntosDeteccion[] = [
                    'lat' => round((float) $deteccion['latitude'], 2),
                    'lng' => round((float) $deteccion['longitude'], 2),
                    'confidence' => round((float) $deteccion['confidence'], 2),
                ];
            }

            $datos = [
                'total_dispositivos' => $totalDispositivos,
                'online' => $online,
                'monitoreando' => $monitoreando,
                'detecciones24' => $detecciones24,
                'alertas24' => $alertas24,
                'ultima' => $ultima,
                'recientes' => $recientes,
                'devices' => $puntos,
                'detections' => $puntosDeteccion,
            ];

            if ($cache !== null) {
                $cache->save($clave, $datos, $ttl);
            }

            return $datos;
        })();

        $ultima = $datos['ultima'];
        $recientes = $datos['recientes'];

        return [
            'status' => 'ok',
            'generated_at' => date('c'),
            'server_time_ms' => (int)round(microtime(true)*1000),
            'operational' => $datos['online'] >= $config->minDevices,
            'stats' => [
                'devices_total' => $datos['total_dispositivos'],
                'devices_online' => $datos['online'],
                'devices_monitoring' => $datos['monitoreando'],
                'detections_24h' => $datos['detecciones24'],
                'alerts_24h' => $datos['alertas24'],
            ],
            'last_alert' => $ultima !== null ? sigraAlertData($ultima, $latUsuario, $lngUsuario) : null,
            'recent_alerts' => array_map(fn (array $alerta): array => sigraAlertData($alerta, $latUsuario, $lngUsuario), $recientes),
            'devices' => $datos['devices'],
            'detections' => $datos['detections'],
            'config' => sigraPublicConfig(),
        ];
    })();
    if (isset($job)) return $json;
    return require __DIR__.'/form.php';
}
if ($action==='panel') {
    $data=['redConfig'=>config(\Config\Red::class),'locale'=>$this->request->getLocale()];
    return require __DIR__.'/form.php';
}
if ($action==='api-config') {
$json=sigraPublicConfig();
            return require __DIR__.'/form.php';
}
if ($action==='api-health') {
$sigra = config(\Config\Sigra::class);

        $json=[
            'status' => 'ok',
            'service' => 'sigra-red',
            'version' => $sigra->version,
            'build' => $sigra->build,
            'api_version' => $sigra->apiVersion,
            'time' => date('c'),
        ];
            return require __DIR__.'/form.php';
}
