<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alert_deliveries.create') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedAlertDeliveries
        || !in_array($method,['insert'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
return require __DIR__.'/deny.php';
