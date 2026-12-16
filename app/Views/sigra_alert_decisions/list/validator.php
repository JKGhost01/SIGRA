<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'sigra_alert_decisions.list') return require __DIR__.'/deny.php';
return require __DIR__.'/deny.php';
