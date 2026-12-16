<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alerts.edit') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission) || !$owner instanceof \App\Models\RedAlerts
        || !in_array($method,['update', 'expirarVencidas'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
return require __DIR__.'/deny.php';
