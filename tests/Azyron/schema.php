<?php
declare(strict_types=1);
require __DIR__.'/../../app/Helpers/azyron_id_helper.php';
function check(bool $condition, string $label): void {
    if (!$condition) throw new RuntimeException($label);
}
if (isset($argv[1])) {
    for ($i=0;$i<25;$i++) echo reserveLegacyId('red_devices', 100, $argv[1])."\n";
    exit;
}
require_once dirname(__DIR__).'/Integration/connection.php';
$db=testConnection('sigra_azyron_test');
$db->query("SET SESSION sql_mode='STRICT_ALL_TABLES'");
$scalar=fn($sql)=>$db->query($sql)->fetch_row()[0];
check($scalar('SELECT DATABASE()')==='sigra_azyron_test','scope');
foreach (['sigra_source_test'=>[8,107,38], 'sigra_azyron_test'=>[8,122,46]] as $schema=>$counts) {
    $where=" WHERE TABLE_SCHEMA='$schema' AND TABLE_NAME<>'migrations'";
    foreach (['COUNT(*) FROM information_schema.TABLES','COUNT(*) FROM information_schema.COLUMNS','COUNT(DISTINCT TABLE_NAME,INDEX_NAME) FROM information_schema.STATISTICS'] as $i=>$part)
        check((int)$scalar("SELECT $part".$where.'')===$counts[$i],$part);
}
foreach (['PRIMARY KEY'=>8,'FOREIGN KEY'=>6,'CHECK'=>14,'UNIQUE'=>14] as $kind=>$count) {
    check((int)$scalar("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND CONSTRAINT_TYPE='$kind'")===$count,$kind);
}
check(!(int)$scalar("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND EXTRA LIKE '%auto_increment%'"),'auto');
function reject(callable $f, int $code): void {
    try { $f(); } catch (mysqli_sql_exception $e) {
        if ($e->getCode()===$code) return;
        throw $e;
    }
    throw new RuntimeException("Expected rejection $code");
}
$db->begin_transaction();
$tables=['seismic_events','red_devices','red_alerts','red_detections','red_alert_deliveries','citizen_reports','sigra_ingestion_batches','sigra_alert_decisions'];
$ids=[];
try {
    foreach ($tables as $table) {
        $row=[];
        $id=$ids[$table]=generateId();
        foreach ($db->query("SHOW COLUMNS FROM $table") as $col) {
            $k=$col['Field'];
            if ($col['Null']==='YES'||$col['Default']!==null) continue;
            $row[$k]=match ($k) {
                'legacy_id'=>(string)random_int(100000000,999999999),'id'=>$id, 'red_device_id'=>$ids['red_devices'], 'red_alert_id'=>$ids['red_alerts'],
                default=>match(true) {
                    $col['Type']==='datetime'=>'2026-12-01 00:00:00',
                    str_contains($col['Type'],'char'),$col['Type']==='text'=>$id,
                    default=>'1'
                }
            };
        }
        $insert=fn($r)=>$db->query("INSERT INTO $table (".implode(',',array_keys($r)).") VALUES ('".implode("','",$r)."')");
        $insert($row);
        foreach (['abcdefabcdefa','123','0123456789ABG'] as $invalid) reject(fn()=>$insert(['id'=>$invalid]+$row),4025);
        reject(fn()=>$insert(['id'=>generateId()]+$row),1062);
        reject(fn()=>$db->query("UPDATE $table SET id=NULL WHERE id='$id'"),1048);
    }
    // Consume the metadata before intentional SQL failures on the same mysqli connection.
    $foreignKeys = $db->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL")->fetch_all(MYSQLI_ASSOC);
    check(count($foreignKeys) === 6, 'Expected six foreign key probes');
    foreach ($foreignKeys as $fk) {
        $t=$fk['TABLE_NAME'];$k=$fk['COLUMN_NAME'];
        reject(fn()=>$db->query("UPDATE $t SET $k='FFFFFFFFFFFFF' WHERE id='$ids[$t]'"),1452);
    }
    reject(fn()=>$db->query("DELETE FROM red_devices WHERE id='".$ids['red_devices']."'"),1451);
    $tries=0;
    insertWithGeneratedId(function ($id) use (&$tries,$db,$ids) {
        $key=++$tries===1?$ids['seismic_events']:$id;
        $db->query("INSERT INTO seismic_events SELECT '$key','probe',occurred_at,latitude,longitude,magnitude,depth_km,location,source,status,sgc_metadata,created_at,updated_at,citizen_reports_count,canonical_seismic_event_id FROM seismic_events WHERE id='".$ids['seismic_events']."'");
    });
    check($tries===2,'retry');
    foreach (['PRIMARY'=>3,'business_unique'=>1] as $key=>$expected) {
        $attempts=0;
        reject(function () use (&$attempts,$key) {
            insertWithGeneratedId(function ($id) use (&$attempts,$key) {
                $attempts++;
                throw new mysqli_sql_exception("Duplicate entry 'test' for key '$key'",1062);
            });
        },1062);
        check($attempts===$expected,'Retry limit');
    }
} finally { $db->rollback(); }
foreach ($ids as $t=>$id) check(!$scalar("SELECT COUNT(*) FROM $t WHERE id='$id'"),'rollback');
echo "Physical schema, format, uniqueness, nullability, FK, PK retry, rollback OK\n";
$dir=getenv('SIGRA_TEST_WRITEPATH').'/sequences';
mkdir($dir);
for ($i=0;$i<6;$i++) {
    $process=proc_open([PHP_BINARY,__FILE__,$dir],[1=>['pipe','w']],$pipes);
    $jobs[]=[$process,$pipes[1]];
}
$all=[];
foreach ($jobs as [$process,$pipe]) {
    foreach (fileLines($pipe) as $line) $all[]=(int)$line;
    fclose($pipe); check(proc_close($process)===0,'worker');
}
function fileLines($pipe): Generator {while (($line=fgets($pipe))!==false) yield $line;}
sort($all);
check($all===range(101,250) && reserveLegacyId('red_devices',0,$dir)===251,'concurrency');
echo "6 workers x 25 reservations, durable restart OK\n";
