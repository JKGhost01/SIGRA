<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alert_deliveries.create') return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    if ($job!=='deliver' || !\App\Libraries\AzyronAccess::canRun($job) || !isset($input['id'],$input['alert_uuid'])) return require __DIR__.'/deny.php';
    $validated=true;
    return require __DIR__.'/procesor.php';
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedAlertDeliveries
        || !in_array($method,['insert'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
return require __DIR__.'/deny.php';
