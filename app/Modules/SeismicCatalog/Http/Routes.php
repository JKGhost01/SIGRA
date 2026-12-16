<?php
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
