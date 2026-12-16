<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_detections.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'insert' => $owner->insert(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
$result=\App\Libraries\AzyronAccess::during($action,static function () use ($devices,$device,$payload,$config,$ahoraMs,$detectadoMs,$lat,$lng,$confianza) {
    $detections=new \App\Models\RedDetections();
    $transaction=sigraTransaction();
    $existente = $detections->findDuplicate((int) $device['id'], $detectadoMs);
    if ($existente !== null) {
        return [
            'status' => 'ok',
            'accepted' => false,
            'duplicate' => true,
            'detection_id' => (int) $existente['id'],
            'alert' => null,
        ];
    }

    // Anti-abuso: separación mínima y cuota por minuto.
    $ultima = $device['last_detection_at'] ? strtotime((string) $device['last_detection_at']) : null;
    if ($ultima !== null && (time() - $ultima) < $config->minSecondsBetweenDetections) {
        throw new \App\Libraries\OperationRejected('Espera unos segundos antes de enviar otra detección.', 429);
    }

    $enUltimoMinuto = $detections->contarDesde($ahoraMs - 60000, (int) $device['id']);
    if ($enUltimoMinuto >= $config->maxDetectionsPerMinute) {
        throw new \App\Libraries\OperationRejected('Demasiadas detecciones en un minuto. El teléfono fue limitado temporalmente.', 429);
    }

    $datos = [
        'device_id' => (int) $device['id'],
        'device_uuid' => (string) $device['device_uuid'],
        'detected_at_ms' => $detectadoMs,
        'received_at_ms' => $ahoraMs,
        'latitude' => $lat,
        'longitude' => $lng,
        'accuracy_m' => sigraNumber($payload['accuracy_m'] ?? null),
        'sta_lta_ratio' => sigraNumber($payload['sta_lta_ratio'] ?? null),
        'peak_accel_mps2' => sigraNumber($payload['peak_accel_mps2'] ?? null),
        'dominant_freq_hz' => sigraNumber($payload['dominant_freq_hz'] ?? null),
        'duration_ms' => isset($payload['duration_ms']) ? max(0, (int) $payload['duration_ms']) : null,
        'confidence' => $confianza,
        'created_at' => date('Y-m-d H:i:s', time()),
    ];

    $deviceId = (int) $device['id'];
    $persist=function () use ($datos,$deviceId,$devices,$detections): int {
        $id=(int)\azyronPersist($detections,'insert',$datos);
        $now=date('Y-m-d H:i:s', time());
        \azyronPersist($devices,'update',$deviceId,['last_detection_at'=>$now,'last_seen_at'=>$now]);
        return $id;
    };
    $detectionId=$transaction ? $transaction->run($persist) : $persist();
    $datos['id']=$detectionId;
    // Alerting and delivery must only see committed observations.
    $evaluacion = azyronTask('evaluate',$datos);

    return [
        'status' => 'ok',
        'accepted' => true,
        'detection_id' => $detectionId,
        'event' => $evaluacion['event'] ?? null,
        'alert' => $evaluacion['alert'] ?? null,
        'message' => $evaluacion['message'] ?? null,
    ];
});
return $this->response->setJSON($result);
