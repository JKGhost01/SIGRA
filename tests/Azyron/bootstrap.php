<?php

declare(strict_types=1);

require dirname(__DIR__) . '/Integration/bootstrap.php';
if ($testDatabase !== 'sigra_azyron_test') throw new LogicException('Unsafe target');
config(Config\Red::class)->fcmEnabled = false;
config(Config\Red::class)->fcmCredentials = '';
