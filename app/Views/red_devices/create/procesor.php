<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_devices.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'insert' => $owner->insert(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
$result=\App\Libraries\AzyronAccess::during($action,static function () use ($devices,$payload,$uuid,$existente) {
    $token = bin2hex(random_bytes(32));
    $datos = [
        'device_uuid' => $uuid,
        'device_token_hash' => hash('sha256', $token),
        'platform' => substr(trim((string) ($payload['platform'] ?? 'android')), 0, 20),
        'manufacturer' => sigraOptionalText($payload['manufacturer'] ?? null, 80),
        'model' => sigraOptionalText($payload['model'] ?? null, 120),
        'os_version' => sigraOptionalText($payload['os_version'] ?? null, 30),
        'app_version' => sigraOptionalText($payload['app_version'] ?? null, 30),
        'fcm_token' => sigraOptionalText($payload['fcm_token'] ?? null, 255),
        'monitoring_enabled' => ! empty($payload['monitoring_enabled']) ? 1 : 0,
        'notifications_enabled' => array_key_exists('notifications_enabled', $payload)
            ? (! empty($payload['notifications_enabled']) ? 1 : 0)
            : 1,
        'alert_radius_km' => max(25, min(1000, (int) ($payload['alert_radius_km'] ?? 250))),
        'min_magnitude' => max(1.0, min(9.0, (float) ($payload['min_magnitude'] ?? 3.0))),
        'last_seen_at' => date('Y-m-d H:i:s', time()),
        'status' => 'active',
    ];

    sigraLocation($datos, $payload);

    if ($existente === null) {
        $id = (int) \azyronPersist($devices,'insert', $datos);
    } else {
        $id = (int) $existente['id'];
        \azyronPersist($devices,'update', $id, $datos);
    }

    $device = $devices->find($id);
    if (! is_array($device)) {
        throw new \App\Libraries\OperationRejected('No fue posible registrar el teléfono.', 500);
    }

    return [
        'status' => 'ok',
        'device_token' => $token,
        'device' => sigraDeviceData($device),
        'config' => sigraPublicConfig(),
    ];
});
return $this->response->setJSON($result);
