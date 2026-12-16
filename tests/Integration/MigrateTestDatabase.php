<?php

require __DIR__ . '/bootstrap.php';
expectArchitecture(db_connect()->database === $testDatabase, 'Unexpected migration database');
if ($testDatabase!=='sigra_source_test') throw new LogicException('Only isolated source migrations are allowed');
config(Config\Migrations::class)->enabled=true;
service('migrations')->setNamespace('App')->latest();
echo "Migrations complete in dedicated test database.\n";
