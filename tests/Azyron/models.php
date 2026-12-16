<?php
require __DIR__.'/bootstrap.php';
foreach (glob(APPPATH.'Models/*.php') as $path) {
    $name='App\\Models\\'.basename($path,'.php');
    new $name();
}
foreach (['listEvents','alerting','sensorNetwork','submitCitizenReport','syncEvents'] as $name) service($name);
$db=db_connect();
$db->transBegin();
try {
    $catalog=new App\Models\SeismicEvents();
    $event=['id'=>'demo-1','fecha_hora'=>date('Y-m-d H:i:s'),'latitud'=>4.2,'longitud'=>-74,'magnitud'=>4.5,'profundidad'=>8,'ubicacion'=>'Demo','fuente'=>'SGC','estado'=>'automatico','sgc_metadata'=>'{}'];
    $catalog->guardarEventos([$event]);
    expectArchitecture($catalog->obtenerPorId('demo-1')['ubicacion']==='Demo','detail');
    expectArchitecture(count(service('listEvents')->recent())>0,'catalog');
    $devices=new App\Models\RedDevices();
    $id=$devices->insert(['device_uuid'=>'model-test','device_token_hash'=>hash('sha256','model-test')]);
    $d=new App\Models\RedDetections();
    $d->insert(['device_id'=>$id,'device_uuid'=>'model-test','detected_at_ms'=>42,'received_at_ms'=>43,'latitude'=>4,'longitude'=>-73]);
    expectArchitecture((int)$d->findDuplicate($id,42)['device_id']===$id,'device mapping');
    expectArchitecture($db->transStatus(),'DB status');
    echo "8 models, service wiring, catalog and detection OK\n";
} finally { $db->transRollback(); }
