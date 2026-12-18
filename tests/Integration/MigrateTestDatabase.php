<?php

require __DIR__ . '/bootstrap.php';
expectArchitecture(db_connect()->database === $testDatabase, 'Unexpected migration database');
if ($testDatabase!=='sigra_source_test') throw new LogicException('Only isolated source migrations are allowed');
expectArchitecture(db_connect()->listTables() === [], 'Source schema must be empty');
config(Config\Migrations::class)->enabled=true;
expectArchitecture(service('migrations')->setNamespace('App')->latest(), 'Source migrations failed');
expectArchitecture(db_connect()->table('migrations')->countAllResults() === 6, 'Expected six source migrations');
echo "Migrations complete in dedicated test database.\n";
