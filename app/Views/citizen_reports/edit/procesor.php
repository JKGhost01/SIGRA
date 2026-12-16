<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'citizen_reports.edit') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    $now=$input['now'];
    $policy=\Config\Services::reportPolicy();
    $reports=new \App\Models\CitizenReports();
    $catalog=new \App\Models\SeismicEvents();
    $matcher=new \App\Libraries\CitizenReportMatcher($policy);
    $format=static fn(int $time)=>date('Y-m-d H:i:s',$time);
    $now ??= time();
    $reports->transaction(function () use ($now,$policy,$reports,$catalog,$format,$matcher): void {
        $since = $now - $policy->pendingHours * 3600;
        \azyronPersist($reports,'expireAndPurge', $format($since), $format($now - $policy->retentionDays * 86400));
        $events = $catalog->sgcEvents($format($since - $policy->matchSeconds));
        $rows = $reports->recentReports($format($since - 2 * $policy->matchSeconds));
        $result = $matcher->classify($rows, $events);
        \azyronPersist($reports,'updateReports', $result['reports']);
        \azyronPersist($catalog,'updateCounts', $result['events']);
    });
    return null;
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    return match ($method) {
        'updateReports' => $owner->updateReports(...$values),
        'reassign' => $owner->reassign(...$values),
        default => throw new LogicException('Unexpected operation'),
    };
}
return require __DIR__.'/deny.php';
