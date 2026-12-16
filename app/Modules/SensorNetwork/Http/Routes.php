<?php
$routes->get('red','RedDevices::list/panel');
foreach (['api/red','api/v1/red'] as $prefix) {
    foreach (['config','red','health'] as $action) $routes->get("$prefix/$action",'RedDevices::list/api-'.$action);
    $routes->get("$prefix/alertas",'RedAlerts::list/api-nearby',['filter'=>'apiauth:network']);
    foreach (['registro'=>'RedDevices::create','estado'=>'RedDevices::edit','deteccion'=>'RedDetections::create','desactivar'=>'RedDevices::edit'] as $action=>$handler) {
        $routes->post("$prefix/$action",$handler.'/api-'.$action,['filter'=>'apiauth:network']);
    }
}
