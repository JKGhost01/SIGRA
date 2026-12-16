<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
putenv('SIGRA_TEST_DATABASE=sigra_azyron_test');
foreach (['hostname'=>'127.0.0.1','port'=>'3306','username'=>'root','password'=>''] as $key=>$val) putenv("database.default.$key=$val");
require dirname(__DIR__).'/Integration/bootstrap.php';
if (db_connect()->database!=='sigra_azyron_test') throw new LogicException('Unsafe target');
config(Config\Red::class)->fcmEnabled=false;
config(Config\Red::class)->fcmCredentials='';
