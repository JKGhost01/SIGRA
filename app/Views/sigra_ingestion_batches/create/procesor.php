<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'sigra_ingestion_batches.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'record' => $owner->record(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
return require __DIR__.'/deny.php';
