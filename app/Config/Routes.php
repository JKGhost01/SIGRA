<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'SeismicEvents::list/home');
$routes->get('language/(:segment)', 'SeismicEvents::list/language/$1');

$routes->get('sismos', 'SeismicEvents::list/catalog');
$routes->get('sismos/globales', 'SeismicEvents::list/global');
$routes->get('sismos/historico', 'SeismicEvents::list/history');
$routes->get('sismos/detalle/(:segment)', 'SeismicEvents::view/detail/$1');
foreach (['edit','delete'] as $op) {
    $routes->match(['GET','POST'], 'sismos/'.$op.'/(:segment)', 'SeismicEvents::'.$op.'/blocked/$1', ['filter'=>'denyeventwrites']);
}
foreach (['api/sismos','api/v1/sismos'] as $prefix) {
    foreach (['recent'=>'recent','ultimo'=>'latest','alertas'=>'alerts'] as $path=>$action) {
        $routes->get("$prefix/$path",'SeismicEvents::list/api-'.$action,['filter'=>'apiauth:catalog']);
    }
    $routes->get($prefix.'/detalle/(:segment)','SeismicEvents::view/api-detail/$1',['filter'=>'apiauth:catalog']);
}
$routes->get('sismos/sync','SeismicEvents::list/poll');


$routes->match(['GET','POST'],'sismos/create','CitizenReports::create/report',['filter'=>['csrf','reportguard']]);


$routes->get('red','RedDevices::list/panel');
foreach (['api/red','api/v1/red'] as $prefix) {
    foreach (['config','red','health'] as $action) $routes->get("$prefix/$action",'RedDevices::list/api-'.$action);
    $routes->get("$prefix/alertas",'RedAlerts::list/api-nearby',['filter'=>'apiauth:network']);
    foreach (['registro'=>'RedDevices::create','estado'=>'RedDevices::edit','deteccion'=>'RedDetections::create','desactivar'=>'RedDevices::edit'] as $action=>$handler) {
        $routes->post("$prefix/$action",$handler.'/api-'.$action,['filter'=>'apiauth:network']);
    }
}

foreach (['api/health','api/v1/health'] as $path) $routes->get($path,'SeismicEvents::list/api-health');
foreach (['app-movil' => 'mobile', 'acerca-de' => 'about', 'politica-privacidad' => 'privacy', 'tratamiento-datos' => 'processing', 'politica-cookies' => 'cookies', 'terminos-uso' => 'terms'] as $path => $action) {
    $routes->get($path, 'SeismicEvents::list/' . $action);
}
