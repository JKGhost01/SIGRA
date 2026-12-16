<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alerts.edit') return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    if ($job!=='cancel'||!\App\Libraries\AzyronAccess::canRun($job)) return require __DIR__.'/deny.php';
    $uuid=$input['uuid']??'';
    $reason=$input['reason']??'';
    if (!preg_match('/^[a-f0-9-]{36}$/iD',$uuid)||trim($reason)===''||strlen($reason)>160) throw new InvalidArgumentException('Invalid cancellation');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedAlerts
        || !in_array($method,['update', 'expirarVencidas'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
return require __DIR__.'/deny.php';
