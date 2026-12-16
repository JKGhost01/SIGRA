<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_devices.edit') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'update' => $owner->update(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
$result=\App\Libraries\AzyronAccess::during($action,static function () use ($devices,$action,$device,$payload) {
    if ($action==='api-desactivar') {
        \azyronPersist($devices,'update', (int) $device['id'], [
            'status' => 'inactive',
            'monitoring_enabled' => 0,
            'fcm_token' => null,
            'last_seen_at' => date('Y-m-d H:i:s', time()),
        ]);
        return ['status'=>'ok','message'=>'El teléfono dejó de participar en la red.'];
    }
    $datos = [
        'last_seen_at' => date('Y-m-d H:i:s', time()),
        'monitoring_enabled' => ! empty($payload['monitoring_enabled']) ? 1 : 0,
    ];

    if (array_key_exists('notifications_enabled', $payload)) {
        $datos['notifications_enabled'] = ! empty($payload['notifications_enabled']) ? 1 : 0;
    }
    if (isset($payload['fcm_token'])) {
        $datos['fcm_token'] = sigraOptionalText($payload['fcm_token'], 255);
    }
    if (isset($payload['app_version'])) {
        $datos['app_version'] = sigraOptionalText($payload['app_version'], 30);
    }
    if (isset($payload['battery_level'])) {
        $datos['battery_level'] = max(0, min(100, (int) $payload['battery_level']));
    }
    if (isset($payload['alert_radius_km'])) {
        $datos['alert_radius_km'] = max(25, min(1000, (int) $payload['alert_radius_km']));
    }
    if (isset($payload['min_magnitude'])) {
        $datos['min_magnitude'] = max(1.0, min(9.0, (float) $payload['min_magnitude']));
    }

    sigraLocation($datos, $payload);
    \azyronPersist($devices,'update', (int) $device['id'], $datos);

    $actualizado = $devices->find((int) $device['id']);

    return [
        'status' => 'ok',
        'server_time_ms' => (int)round(microtime(true)*1000),
        'device' => is_array($actualizado) ? sigraDeviceData($actualizado) : null,
        'config' => sigraPublicConfig(),
        'active_alerts' => (new \App\Models\RedAlerts())->countActive(),
    ];
});
return $this->response->setJSON($result);
