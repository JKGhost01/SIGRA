<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alerts.list') return require __DIR__.'/deny.php';
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
[$lat,$lng]=\App\Shared\Http\ApiInput::coordinates($this->request->getGet('lat'),$this->request->getGet('lng'),true);
$token=trim($this->request->getHeaderLine('X-Device-Token'));
$network=service('sensorNetwork');
$device=$token===''?null:$network->autenticar($token);
if ($token!=='' && !$device) return require __DIR__.'/deny.php';
$alerts=$network->alertasCercanas($device,(float)$lat,(float)$lng);
return require __DIR__.'/form.php';
