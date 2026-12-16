<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_detections.list') return require __DIR__.'/deny.php';
return require __DIR__.'/deny.php';
