<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_detections.create') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedDetections
        || !in_array($method,['insert'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
$token=trim($this->request->getHeaderLine('X-Device-Token'));
$network=service('sensorNetwork');
$device=$network->autenticar($token);
if (!$device) return require __DIR__.'/deny.php';
$payload=$action==='api-desactivar'?[]:\App\Modules\SensorNetwork\Http\Requests\NetworkPayloadRequest::parse($this->request);
$payload=array_intersect_key($payload,array_flip([
    'device_uuid','platform','manufacturer','model','os_version','app_version','fcm_token',
    'latitude','longitude','lat','lng','accuracy_m','battery_level','alert_radius_km','min_magnitude',
    'confidence','sta_lta_ratio','peak_accel_mps2','dominant_freq_hz','duration_ms','detected_at_ms',
    'monitoring_enabled','notifications_enabled','simulated',
]));
$validated=true;
return require __DIR__.'/procesor.php';
