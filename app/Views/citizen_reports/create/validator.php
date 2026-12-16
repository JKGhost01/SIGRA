<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'citizen_reports.create') return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission) || !$owner instanceof \App\Models\CitizenReports
        || !in_array($method,['insert'],true)) return require __DIR__.'/deny.php';
    if (!azyronValues($method,$values)) throw new InvalidArgumentException('Invalid internal arguments');
    $validated=true;
    return require __DIR__.'/procesor.php';
}
use App\Modules\CitizenReports\Domain\ReportRejected;
use App\Modules\CitizenReports\Http\Requests\SubmitCitizenReportRequest;
use App\Modules\CitizenReports\Application\Commands\SubmitReport\SubmitReportCommand;
if (!azyronHttp($permission,$action,$this->request) || $this->request->getMethod()!=='POST') return require __DIR__.'/deny.php';
$datos = SubmitCitizenReportRequest::input($this->request);

// Reject invalid input before constructing persistence adapters.
service('reportValidator')->validate(SubmitCitizenReportRequest::canonical($datos), service('sigraClock')->now()->getTimestamp());
$legal = config(\Config\Legal::class);
if (!$legal->contactReady()) throw new ReportRejected('Sigra.reportPolicyNotReady', 503);
if ($this->request->getPost('privacy_consent') !== '1' || $this->request->getPost('privacy_version') !== $legal->policyVersion) {
    throw new ReportRejected('Sigra.reportPrivacyRequired', 422);
}
$visitor = session()->get('citizen_reporter');
if (!is_string($visitor) || $visitor === '') {
    $visitor = bin2hex(random_bytes(32));

}

$command=new SubmitReportCommand(SubmitCitizenReportRequest::canonical($datos),$visitor,$this->request->getIPAddress(),$legal->policyVersion);
$validated=true;
return require __DIR__.'/procesor.php';
