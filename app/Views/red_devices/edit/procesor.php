<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'red_devices.edit') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'update' => $owner->update(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
if ($action==='api-desactivar') {
    AzyronAccess::during($action,fn()=>$network->desactivarDispositivo($device));
    return $this->response->setJSON(['status'=>'ok','message'=>'El teléfono dejó de participar en la red.']);
}
return $this->response->setJSON(AzyronAccess::during($action,fn()=>$network->latir($device,$payload)));
