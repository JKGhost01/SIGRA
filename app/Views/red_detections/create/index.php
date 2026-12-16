<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_detections.create') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return require __DIR__.'/validator.php';
}
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
$token=trim($this->request->getHeaderLine('X-Device-Token'));
$devices=new \App\Models\RedDevices();
$device=($token==='' ? null : $devices->buscarPorToken(hash('sha256',$token)));
if (!$device) return require __DIR__.'/deny.php';
return require __DIR__.'/validator.php';
