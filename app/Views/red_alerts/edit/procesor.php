<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alerts.edit') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    $alerts=new \App\Models\RedAlerts();
    $transactions=sigraTransaction();
    if (trim($reason) === '' || strlen($reason) > 160) throw new \InvalidArgumentException('Indica un motivo de hasta 160 caracteres.');
    $alert = $alerts->buscarPorUuid($uuid);
    if ($alert === null) throw new \App\Libraries\OperationRejected('Alerta inexistente.', 404);
    if ($alert['status'] !== 'active') throw new \App\Libraries\OperationRejected('La alerta ya no está activa.', 409);
    $candidate = new \App\Libraries\AlertCandidate($uuid, \App\Libraries\CandidateState::ConfirmedByPolicy);
    $candidate->transition(\App\Libraries\CandidateState::Cancelled);
    $transactions->run(function () use ($alerts,$uuid, $reason, $alert): void {
        sigraDecision('alert:' . $uuid, 'cancelled', $reason, ['actor' => 'server_cli']);
        \azyronPersist($alerts,'update', (int) $alert['id'], ['status' => 'cancelled']);
    });
    return null;
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'update' => $owner->update(...$values),
        'expirarVencidas' => $owner->expirarVencidas(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
return require __DIR__.'/deny.php';
