<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'sigra_ingestion_batches.list') return require __DIR__.'/deny.php';
return require __DIR__.'/deny.php';
