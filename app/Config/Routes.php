<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', '\App\Modules\System\Http\Controllers\Language::home');
$routes->get('language/(:segment)', '\App\Modules\System\Http\Controllers\Language::change/$1');
foreach (['SeismicCatalog', 'CitizenReports', 'SensorNetwork', 'System'] as $module) {
    require APPPATH . 'Modules/' . $module . '/Http/Routes.php';
}
