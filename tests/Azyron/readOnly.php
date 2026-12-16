<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
$db=db_connect();
$checksum=static function () use ($db) {
    $state=[];
    foreach ($db->listTables() as $name) {
        $state[$name]=$db->query('CHECKSUM TABLE '.$db->escapeIdentifiers($name).' EXTENDED')->getRowArray()['Checksum'];
        expectArchitecture($state[$name]!==null,'No checksum available');
    }
    return $state;
};
$before=$checksum();
foreach (['sismos','sismos/historico','sismos/sync','sismos/detalle/SGC-LOCAL-TEST','red','api/red/red','sismos/create'] as $path) {
    $ch=curl_init('http://127.0.0.1:18741/'.$path);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12]);
    curl_exec($ch);
    expectArchitecture(curl_getinfo($ch,CURLINFO_RESPONSE_CODE)===200,$path);
}
foreach (azyronPermissions() as $permission=>$mode) {
    expectArchitecture(!\App\Libraries\AzyronAccess::permits($permission),'Unexpected direct access');
}
foreach (['sigra:sync','sigra:alert-cancel','red:limpiar','sigra:db-optimize','api-registro','api-deteccion','report'] as $flow) {
    try { \App\Libraries\AzyronAccess::during($flow,fn()=>true); throw new RuntimeException('Direct invocation'); }
    catch (LogicException $expected) {}
}
try {
    azyronPersist(new App\Models\SigraAlertDecisions(),'record',[]);
    throw new RuntimeException('Invalid direct invocation');
} catch (LogicException $expected) {}
expectArchitecture($before===$checksum(),'GET or denied operation changed data');
echo "Stable checksums on 8 tables, 7 GETs, 40 closed permissions without context and invalid command dispatch OK\n";
