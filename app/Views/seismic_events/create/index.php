<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'seismic_events.create') return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return require __DIR__.'/validator.php';
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return require __DIR__.'/validator.php';
}
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
return require __DIR__.'/validator.php';
