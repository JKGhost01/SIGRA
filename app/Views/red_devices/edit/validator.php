<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_devices.edit') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedDevices
        || !in_array($method,['update'],true)) return require __DIR__.'/deny.php';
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
$validated=true;
return require __DIR__.'/procesor.php';
