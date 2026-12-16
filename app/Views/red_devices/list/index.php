<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_devices.list') return require __DIR__.'/deny.php';
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
use App\Shared\Http\ApiInput;
if ($action==='panel') {
    $data=['redConfig'=>config(\Config\Red::class),'locale'=>$this->request->getLocale()];
    return require __DIR__.'/form.php';
}
if ($action==='api-config') {
$json=service('sensorNetwork')->configPublica();
            return require __DIR__.'/form.php';
}
if ($action==='api-red') {
[$latitud, $longitud] = ApiInput::coordinates(
            $this->request->getGet('lat'), $this->request->getGet('lng'));

        $json=
            service('sensorNetwork')->estadisticasPublicas($latitud, $longitud);
            return require __DIR__.'/form.php';
}
if ($action==='api-health') {
$sigra = config(\Config\Sigra::class);

        $json=[
            'status' => 'ok',
            'service' => 'sigra-red',
            'version' => $sigra->version,
            'build' => $sigra->build,
            'api_version' => $sigra->apiVersion,
            'time' => date('c'),
        ];
            return require __DIR__.'/form.php';
}
