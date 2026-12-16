<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_alert_deliveries.list') return require __DIR__.'/deny.php';
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
return require __DIR__.'/form.php';
