<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'seismic_events.edit') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission) || !$owner instanceof \App\Models\SeismicEvents
        || !in_array($method,['link', 'recount', 'updateCounts'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
return require __DIR__.'/deny.php';
