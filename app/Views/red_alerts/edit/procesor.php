<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alerts.edit') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'update' => $owner->update(...$values),
        'expirarVencidas' => $owner->expirarVencidas(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
return require __DIR__.'/deny.php';
