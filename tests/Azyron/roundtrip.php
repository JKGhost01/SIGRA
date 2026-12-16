<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../../app/Helpers/azyron_id_helper.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db=new mysqli('127.0.0.1','root','','sigra_source_test',3306);
$db->set_charset('utf8mb4');
$db->query("SET SESSION sql_mode='STRICT_ALL_TABLES'");
function executeLocal(string $sql, array $args): mysqli_stmt {
    global $db;
    $stmt=$db->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
function addRow(string $table,array $row): void {
    $names=implode(',',array_keys($row));
    $params=implode(',',array_fill(0,count($row),'?'));
    executeLocal("INSERT INTO $table ($names) VALUES ($params)",array_values($row));
}
function getRow(string $table,string $key,string $id): array {
    $row=executeLocal("SELECT * FROM $table WHERE $key=?",[$id])->get_result()->fetch_assoc();
    if (!$row) throw new RuntimeException("Missing row in $table");
    return $row;
}
function equalRows(array $a,array $b): void {
    ksort($a);ksort($b);
    if ($a!==$b) throw new RuntimeException('Different fields '.implode(',',array_keys(array_diff_assoc($a,$b))));
}
$seed=bin2hex(random_bytes(6));
$number=(string)random_int(2000000,9000000);
$time='2026-01-12 11:55:23';
$event=['fecha_hora'=>$time,'latitud'=>4.5,'longitud'=>-74.234567,'magnitud'=>5.3,'ubicacion'=>'Simulación Bogotá','sgc_metadata'=>'{"source_id":"local"}'];
$fixtures=[
 'sismos'=>[['id'=>$seed,'citizen_reports_count'=>1]+$event,['id'=>'alias'.$seed,'canonical_event_id'=>$seed]+$event],
 'red_devices'=>[['device_uuid'=>$seed,'device_token_hash'=>hash('sha256',$seed)]],
 'red_alerts'=>[['alert_uuid'=>$seed,'latitude'=>4.5,'longitude'=>-74,'magnitude_estimated'=>5.3,'expires_at'=>$time,'source_id'=>$seed]],
 'red_detections'=>[['device_uuid'=>$seed,'device_id'=>$number,'cluster_id'=>$number,'latitude'=>4.5,'longitude'=>-74,'detected_at_ms'=>1790000000123,'received_at_ms'=>1790000000150,'created_at'=>$time]],
 'red_alert_deliveries'=>[['device_id'=>$number,'alert_id'=>$number,'distance_km'=>4.25,'created_at'=>$time]],
 'citizen_reports'=>[['reported_at'=>$time,'latitude'=>4.5,'longitude'=>-74,'felt_intensity'=>4,'place'=>'Local','reporter_key'=>hash('sha256',$seed),'network_key'=>hash('sha256',$seed.'n'),'event_id'=>$seed,'status'=>'confirmed','created_at'=>$time,'consent_at'=>$time,'consent_version'=>'test']],
 'sigra_ingestion_batches'=>[['batch_id'=>bin2hex(random_bytes(16)),'started_at_utc'=>$time,'finished_at_utc'=>$time,'duration_ms'=>123,'saved_count'=>1,'summary'=>'{}']],
 'sigra_alert_decisions'=>[['candidate_id'=>'alert:'.$seed,'state'=>'cancelled','algorithm_version'=>'test','reason'=>'test','evidence'=>'{"test":true}','recorded_at_utc'=>$time]],
];
$rename=['fecha_hora'=>'occurred_at','latitud'=>'latitude','longitud'=>'longitude','magnitud'=>'magnitude','profundidad'=>'depth_km','ubicacion'=>'location','fuente'=>'source','estado'=>'status','canonical_event_id'=>'canonical_seismic_event_id','event_id'=>'seismic_event_id','device_id'=>'red_device_id','alert_id'=>'red_alert_id','cluster_id'=>'red_alert_id'];
$fk=['canonical_event_id'=>'sismos','event_id'=>'sismos','device_id'=>'red_devices','alert_id'=>'red_alerts','cluster_id'=>'red_alerts'];
$db->begin_transaction();
try {
    $archive=[];
    foreach ($fixtures as $table=>$rows) {
        $target='sigra_azyron_test.'.($table==='sismos'?'seismic_events':$table);
        $key=$table==='sigra_ingestion_batches'?'batch_id':'id';
        $legacy=match($table){'sismos'=>'external_id','sigra_ingestion_batches'=>'batch_id',default=>'legacy_id'};
        foreach ($rows as $row) {
            $row+=[$key=>$number];
            $pk=$row[$key];
            addRow($table,$row);
            $original=getRow($table,$key,$pk);
            $data=[];
            $columns=$rename+[$key=>$legacy];
            foreach ($original as $field=>$value) {
                if (isset($fk[$field]) && $value!==null) $value=$map[$fk[$field]][$value]??throw new RuntimeException('Orphan');
                $data[$columns[$field]??$field]=$value;
            }
            $id=insertWithGeneratedId(fn($id)=>addRow($target,['id'=>$id]+$data));
            $map[$table][$pk]=$id;
            $inverse[$table][$id]=$original[$key];
            $copy=getRow($target,'id',$id);
            $back=[];
            foreach ($original as $field=>$_) {
                $value=$copy[$columns[$field]??$field];
                if (isset($fk[$field]) && $value!==null) $value=$inverse[$fk[$field]][$value]??throw new RuntimeException('Inverse missing');
                $back[$field]=$value;
            }
            equalRows($original,$back);
            $archive[]=compact('table','key','pk','original','back');
        }
    }
    foreach (array_reverse($archive) as $r) {
        executeLocal("DELETE FROM {$r['table']} WHERE {$r['key']}=?",[$r['pk']]);
    }
    foreach ($archive as $r) {
        addRow($r['table'],$r['back']);
        equalRows($r['original'],getRow($r['table'],$r['key'],$r['pk']));
    }
} finally { $db->rollback(); }
foreach ($map as $table=>$pairs) {
    $target=$table==='sismos'?'seismic_events':$table;
    foreach ($pairs as $id) {
        if (executeLocal("SELECT id FROM sigra_azyron_test.$target WHERE id=?",[$id])->get_result()->num_rows) throw new RuntimeException('Rollback failed');
    }
}
echo "8 tables, 9 synthetic rows, 6 edges, forward/inverse row equality, restore and rollback OK\n";
