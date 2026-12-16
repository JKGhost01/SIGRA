<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'citizen_reports.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'insert' => $owner->insert(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
session()->set('citizen_reporter',$visitor);
\App\Libraries\AzyronAccess::during('report',static function () use ($command) {
    $policy=\Config\Services::reportPolicy();
    $validator=service('reportValidator');
    $logger=service('logger');
    $reports=new \App\Models\CitizenReports();
    $networkAddress=static function (string $ip): string {
        $packed = inet_pton($ip);
        // Treat an IPv6 /64 as one network, preventing address rotation from adding votes.
        if (strlen($packed) === 16) {
            if (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") return inet_ntop(substr($packed, 12));
            return bin2hex(substr($packed, 0, 8));
        }
        return inet_ntop($packed);
    };
    $input = $command->input; $visitor = $command->visitor; $ip = $command->ip;
    $now ??= time();
    $report = $validator->validate($input, $now);
    if (strlen($policy->hashKey) < 32 || $visitor === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
        throw new \RuntimeException('Citizen reports require a stable secret and client identity.');
    }
    // Raw IP addresses and session identifiers are never stored in these tables.
    $reporter = hash_hmac('sha256', 'visitor:' . $visitor, $policy->hashKey);
    $network = hash_hmac('sha256', 'network:' . $networkAddress($ip), $policy->hashKey);
    $id = $reports->transaction(function () use ($reports,$policy,$report, $reporter, $network, $now, $command): int {
        if (!$reports->canSubmit($reporter, $network, $now, $policy->hourlyLimit, $policy->dailyLimit)) {
            throw new \App\Libraries\ReportRejected('Sigra.reportRateLimited', 429);
        }
        $consent = $command->consentVersion === null ? [] : ['consent_version' => $command->consentVersion,
            'consent_at' => (new \DateTimeImmutable('@' . $now))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s')];
        return \azyronPersist($reports,'insert', $report + $consent + ['reporter_key' => $reporter, 'network_key' => $network,
            'status' => 'pending', 'created_at' => (new \DateTimeImmutable('@' . $now))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s')]);
    });
    // A saved report remains pending if reconciliation temporarily fails.
    try { azyronTask('reconcile',['now'=>$now]); } catch (Throwable $error) {
        $logger->error('Citizen report matching: {message}', ['message' => $error->getMessage()]);
    }
    return $id;
});
session()->setFlashdata('mensaje',lang('Sigra.reportReceived'));
return redirect()->to(site_url('sismos'),303)->withCookies();
