<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'citizen_reports.edit') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'updateReports' => $owner->updateReports(...$values),
        'reassign' => $owner->reassign(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
return require __DIR__.'/deny.php';
