<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'citizen_reports.create') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return require __DIR__.'/validator.php';
}
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
$legal=config(\Config\Legal::class);
$privacyVersion=$legal->policyVersion;
$privacyContactReady=$legal->contactReady();
$reportToken=\App\Libraries\ReportFormGuard::issue();
$datos=[];
$errores=session()->getFlashdata('error')?[lang('Sigra.reportRejected')]:[];
if ($this->request->getMethod()==='GET') return require __DIR__.'/form.php';
try {
    return require __DIR__.'/validator.php';
} catch (\App\Libraries\ReportRejected $error) {
    $this->response->setStatusCode($error->statusCode);
    if ($error->statusCode===429) $this->response->setHeader('Retry-After','60');
    $errores=[lang($error->messageKey)];
} catch (Throwable $error) {
    log_message('error','Report submission failed');
    $this->response->setStatusCode(503);
    $errores=[lang('Sigra.reportUnavailable')];
}
return require __DIR__.'/form.php';
