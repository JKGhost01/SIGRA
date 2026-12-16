<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
$root=dirname(__DIR__,2);$source=file_get_contents($root.'/app/Commands/SigraSync.php');$entry=file_get_contents($root.'/tools/azyron-sync.php');
if(!str_contains($source,"AzyronAccess::during('sigra:sync'")||!str_contains(file_get_contents($root.'/app/Views/seismic_events/create/procesor.php'),'runIfDue'))throw new RuntimeException('Scheduled ingestion is not dispatched through protected MVC operation');
if(!is_file($root.'/tools/azyron-sync.php')||!str_contains($entry,"'sigra:sync'"))throw new RuntimeException('Scheduled CLI entry missing');
echo "Scheduled synchronization uses the protected CLI-to-MVC operation path.\n";