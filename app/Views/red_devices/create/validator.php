<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_devices.create') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedDevices
        || !in_array($method,['insert'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
$token=trim($this->request->getHeaderLine('X-Device-Token'));
$devices=new \App\Models\RedDevices();
$payload=$action==='api-desactivar'?[]:\App\Libraries\NetworkPayloadRequest::parse($this->request);
$payload=array_intersect_key($payload,array_flip([
    'device_uuid','platform','manufacturer','model','os_version','app_version','fcm_token',
    'latitude','longitude','lat','lng','accuracy_m','battery_level','alert_radius_km','min_magnitude',
    'confidence','sta_lta_ratio','peak_accel_mps2','dominant_freq_hz','duration_ms','detected_at_ms',
    'monitoring_enabled','notifications_enabled','simulated',
]));
$existingToken=$token;
$uuid = trim((string) ($payload['device_uuid'] ?? ''));
if (! preg_match('/^[A-Za-z0-9._:-]{8,64}$/', $uuid)) {
    throw new \App\Libraries\OperationRejected('device_uuid inválido. Debe tener entre 8 y 64 caracteres seguros.', 422);
}

$existente = $devices->buscarPorUuid($uuid);
if ($existente !== null) {
    $expected = (string) ($existente['device_token_hash'] ?? '');
    if ($existingToken === null || $existingToken === '' || $expected === ''
        || !hash_equals($expected, hash('sha256', $existingToken))) {
        throw new \App\Libraries\OperationRejected('Se requiere el token actual para volver a registrar este dispositivo.', 401);
    }
}


$validated=true;
return require __DIR__.'/procesor.php';
