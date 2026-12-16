<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alerts.create') return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    if (!in_array($job,['evaluate','official'],true) || !\App\Libraries\AzyronAccess::canRun($job)) throw new LogicException('Invalid alert channel');
    if ($job==='official' && (($input['fuente']??null)!=='SGC' || !isset($input['id'],$input['latitud'],$input['longitud'],$input['magnitud']))) throw new InvalidArgumentException('Invalid SGC event');
    if ($job==='evaluate' && (!isset($input['id'],$input['device_uuid'],$input['detected_at_ms'],$input['latitude'],$input['longitude']))) throw new InvalidArgumentException('Invalid detection');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedAlerts
        || !in_array($method,['insert'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
return require __DIR__.'/deny.php';
