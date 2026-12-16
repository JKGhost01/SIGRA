<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'citizen_reports.edit') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission) || !$owner instanceof \App\Models\CitizenReports
        || !in_array($method,['updateReports', 'reassign'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
return require __DIR__.'/deny.php';
