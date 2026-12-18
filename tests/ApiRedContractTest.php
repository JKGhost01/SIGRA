<?php

declare(strict_types=1);

/**
 * Contrato mínimo de la API de la red SIGRA.
 *
 * Ejecutar con:
 *   php tests/ApiRedContractTest.php
 */

use App\Libraries\PwaveFusion;

// Route and method checks do not require a database connection.
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
require FCPATH . 'app/Config/Paths.php';
require FCPATH . 'system/Boot.php';
$paths = new Config\Paths();
$paths->envDirectory = sys_get_temp_dir() . '/sigra-contract-no-env-' . bin2hex(random_bytes(8));
CodeIgniter\Boot::bootConsole($paths);
require __DIR__ . '/bootstrap.php';

$fallos = 0;
$comprobar = static function (string $nombre, bool $ok) use (&$fallos): void {
    if ($ok) {
        echo "OK  {$nombre}\n";
        return;
    }
    $fallos++;
    echo "FALLO {$nombre}\n";
};

$metodos = ['config', 'red', 'health', 'registro', 'estado', 'deteccion', 'alertas', 'desactivar'];
$router=service('routes');
$router->loadRoutes();
foreach (['api/red','api/v1/red'] as $prefix) {
    foreach ($metodos as $metodo) {
        $verb=in_array($metodo,['config','red','health','alertas'],true)?'GET':'POST';
        $path=$prefix.'/'.$metodo;
        $handler=$router->getRoutes($verb)[$path]??'';
        [$controller,$operation]=array_pad(explode('::',explode('/',$handler)[0]),2,'');
        $comprobar("$verb $path", $controller!=='' && method_exists($controller,$operation));
    }
}

$comprobar('PwaveFusion::estimarOrigen', method_exists(PwaveFusion::class, 'estimarOrigen'));
$comprobar('PwaveFusion::agrupar', method_exists(PwaveFusion::class, 'agrupar'));

$comprobar('RedDetections::insert', method_exists(App\Models\RedDetections::class, 'insert'));
$comprobar('RedAlerts::activas', method_exists(App\Models\RedAlerts::class, 'activas'));
$comprobar('AzyronAccess::during', method_exists(App\Libraries\AzyronAccess::class, 'during'));
echo $fallos === 0 ? "\nContrato de la API Red correcto.\n" : "\n{$fallos} comprobación(es) fallaron.\n";
exit($fallos === 0 ? 0 : 1);
