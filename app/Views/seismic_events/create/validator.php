<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'seismic_events.create') return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    if ($job!=='synchronize' || !\App\Libraries\AzyronAccess::canRun($job) || $input!==[]) return require __DIR__.'/deny.php';
    $validated=true;
    return require __DIR__.'/procesor.php';
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission) || !$owner instanceof \App\Models\SeismicEvents
        || !in_array($method,['guardarEventos'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    foreach ($values[0] as $row) {
        if (!is_array($row) || trim((string)($row['id']??''))==='' || strlen((string)$row['id'])>24 ||
            !in_array($row['fuente']??null,['SGC','USGS','EMSC','GEONET','GEOFON','INGV'],true) ||
            !is_numeric($row['latitud']??null) || abs((float)$row['latitud'])>90 ||
            !is_numeric($row['longitud']??null) || abs((float)$row['longitud'])>180 ||
            !is_numeric($row['magnitud']??null) || !isset($row['fecha_hora'],$row['ubicacion'])) {
            throw new InvalidArgumentException('Invalid normalized event');
        }
    }
    $validated=true;
    return require __DIR__.'/procesor.php';
}
return require __DIR__.'/deny.php';
