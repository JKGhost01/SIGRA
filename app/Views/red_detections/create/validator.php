<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_detections.create') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedDetections
        || !in_array($method,['insert'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
$token=trim($this->request->getHeaderLine('X-Device-Token'));
$devices=new \App\Models\RedDevices();
$device=($token==='' ? null : $devices->buscarPorToken(hash('sha256',$token)));
if (!$device) return require __DIR__.'/deny.php';
$payload=$action==='api-desactivar'?[]:\App\Libraries\NetworkPayloadRequest::parse($this->request);
$payload=array_intersect_key($payload,array_flip([
    'device_uuid','platform','manufacturer','model','os_version','app_version','fcm_token',
    'latitude','longitude','lat','lng','accuracy_m','battery_level','alert_radius_km','min_magnitude',
    'confidence','sta_lta_ratio','peak_accel_mps2','dominant_freq_hz','duration_ms','detected_at_ms',
    'monitoring_enabled','notifications_enabled','simulated',
]));
$config=config(\Config\Red::class);
if (($payload['simulated'] ?? false) === true) {
    return $this->response->setJSON(['status'=>'ok','accepted'=>false,'simulated'=>true,'alert'=>null]);
}
foreach (['latitude', 'lat', 'longitude', 'lng', 'confidence', 'detected_at_ms',
    'accuracy_m', 'sta_lta_ratio', 'peak_accel_mps2', 'dominant_freq_hz', 'duration_ms'] as $key) {
    if (isset($payload[$key]) && (!is_numeric($payload[$key]) || !is_finite((float) $payload[$key]))) {
        throw new \App\Libraries\OperationRejected('La señal contiene valores numéricos inválidos.', 422);
    }
}
$ahoraMs = (int)round(microtime(true)*1000);
$detectadoMs = sigraDetectionMs($payload['detected_at_ms'] ?? null) ?? $ahoraMs;
$edadSegundos = ($ahoraMs - $detectadoMs) / 1000;

if ($edadSegundos > $config->maxDetectionAgeSeconds) {
    throw new \App\Libraries\OperationRejected('La detección es demasiado antigua para ser útil.', 422);
}
if ($edadSegundos < -$config->futureToleranceSeconds) {
    throw new \App\Libraries\OperationRejected('El reloj del teléfono está adelantado. Sincroniza la hora automática.', 422);
}

$lat = sigraNumber($payload['latitude'] ?? $payload['lat'] ?? null);
$lng = sigraNumber($payload['longitude'] ?? $payload['lng'] ?? null);
if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    throw new \App\Libraries\OperationRejected('Coordenadas inválidas.', 422);
}

$confianza = max(0.0, min(1.0, sigraNumber($payload['confidence'] ?? null) ?? 0.5));
if ($confianza < $config->minDetectionConfidence) {
    throw new \App\Libraries\OperationRejected('La detección tiene muy poca confianza para ingresar a la red.', 422);
}


$validated=true;
return require __DIR__.'/procesor.php';
