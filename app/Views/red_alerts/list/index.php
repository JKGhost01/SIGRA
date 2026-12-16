<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alerts.list') return require __DIR__.'/deny.php';
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
[$lat,$lng]=\App\Libraries\ApiInput::coordinates($this->request->getGet('lat'),$this->request->getGet('lng'),true);
$token=trim($this->request->getHeaderLine('X-Device-Token'));
$devices=new \App\Models\RedDevices();
$device=$token===''?null:($token==='' ? null : $devices->buscarPorToken(hash('sha256',$token)));
if ($token!=='' && !$device) return require __DIR__.'/deny.php';
$alertas = (new \App\Models\RedAlerts())->activas(30);
$resultado = [];

foreach ($alertas as $alerta) {
    $distancia = \App\Libraries\GeoDistance::km(
        $lat,
        $lng,
        (float) $alerta['latitude'],
        (float) $alerta['longitude'],
    );

    if ($distancia > (float) $alerta['radius_km']) {
        continue;
    }

    if ($device !== null && $distancia > (float) ($device['alert_radius_km'] ?? 1000)) {
        continue;
    }

    $resultado[] = sigraAlertData($alerta, $lat, $lng);
}

$alerts=$resultado;
return require __DIR__.'/form.php';
