<?php

declare(strict_types=1);

/**
 * Contrato mínimo de la API de la red SIGRA.
 *
 * Ejecutar con:
 *   php tests/ApiRedContractTest.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

require __DIR__.'/Azyron/bootstrap.php';
use App\Libraries\PwaveFusion;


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
