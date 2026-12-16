<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'citizen_reports.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'insert' => $owner->insert(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
session()->set('citizen_reporter',$visitor);
AzyronAccess::during('report',fn()=>service('submitCitizenReport')->handle($command));
session()->setFlashdata('mensaje',lang('Sigra.reportReceived'));
return redirect()->to(site_url('sismos'),303)->withCookies();
