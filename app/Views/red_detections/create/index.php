<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_detections.create') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return require __DIR__.'/validator.php';
}
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
$token=trim($this->request->getHeaderLine('X-Device-Token'));
$network=service('sensorNetwork');
$device=$network->autenticar($token);
if (!$device) return require __DIR__.'/deny.php';
return require __DIR__.'/validator.php';
