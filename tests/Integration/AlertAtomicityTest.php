<?php

declare(strict_types=1);

use App\Models\RedAlerts;
use App\Models\RedDevices;

require dirname(__DIR__) . '/Azyron/bootstrap.php';

$db = db_connect();
$write = getenv('SIGRA_TEST_WRITEPATH');
expectArchitecture($write && realpath($write) === realpath(WRITEPATH), 'Isolated CLI write path required');
foreach ($db->listTables() as $table) {
    expectArchitecture($db->table($table)->countAllResults() === 0, 'Alert integration requires an empty target');
}

$event = 'SGC-LOCAL-' . strtoupper(bin2hex(random_bytes(5)));
$device = 'QA-' . $event;
$alerts = new RedAlerts($db);
$run = static function (string ...$args) use ($event): void {
    $env = array_replace(getenv(), [
        'CI_ENVIRONMENT' => 'development', 'SIGRA_LOCAL_FIXTURE' => 'true', 'SIGRA_LOCAL_EVENT' => $event,
        'red.alertingEnabled' => 'true', 'red.fcmEnabled' => 'false', 'red.fcmCredentials' => '',
    ]);
    foreach (['sgc', 'global', 'emsc', 'geonet', 'geofon', 'ingv'] as $source) {
        $env['quakes.' . $source . 'Enabled'] = 'false';
    }
    $process = proc_open([PHP_BINARY, dirname(__DIR__) . '/Support/spark', ...$args], [], $pipes, ROOTPATH, $env);
    expectArchitecture(is_resource($process) && proc_close($process) === 0, 'Failed isolated CLI command ' . $args[0]);
};

try {
    (new RedDevices($db))->insert([
        'device_uuid' => $device, 'device_token_hash' => hash('sha256', $device),
        'latitude' => 4.6, 'longitude' => -74.1, 'notifications_enabled' => 1,
        'last_seen_at' => (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
    ]);
    // Fail the decision write after the alert insert, using only the disposable CLI sequence.
    $sequences = WRITEPATH . 'legacy-sequences/';
    $decisionSequence = $sequences . 'sigra_alert_decisions.seq';
    $file = fopen($decisionSequence, 'xb');
    expectArchitecture($file !== false && fwrite($file, 'invalid') === 7 && fclose($file), 'Could not isolate audit failure');
    try {
        $run('sigra:sync');
        expectArchitecture(is_file($sequences . 'red_alerts.seq'), 'The fixture never reached alert creation');
        expectArchitecture($alerts->buscarPorSource('sgc', $event) === null, 'Unaudited alert escaped the transaction');
        expectArchitecture($db->table('sigra_alert_decisions')->countAllResults() === 0, 'Failed decision persisted');
        expectArchitecture($db->table('red_alert_deliveries')->countAllResults() === 0, 'Early delivery escaped rollback');
    } finally {
        unlink($decisionSequence);
    }

    $run('sigra:sync');
    $alert = $alerts->buscarPorSource('sgc', $event);
    expectArchitecture(($alert['status'] ?? null) === 'active', 'No active alert after audit recovery');
    $uuid = $alert['alert_uuid'];
    $states = static fn() => array_column($db->table('sigra_alert_decisions')
        ->where('candidate_id', 'alert:' . $uuid)->orderBy('legacy_id')->get()->getResultArray(), 'state');
    expectArchitecture($states() === ['confirmed_by_policy'], 'Alert and decision did not commit together');
    $run('sigra:sync');
    $deliveries = $db->table('red_alert_deliveries')->get()->getResultArray();
    expectArchitecture(count($deliveries) === 1 && $deliveries[0]['channel'] === 'poll', 'Expected one polling delivery');
    expectArchitecture($db->table('red_alerts')->countAllResults() === 1, 'Duplicate alert after replay');
    $run('sigra:alert-cancel', $uuid, 'Isolated atomicity check');
    expectArchitecture($alerts->buscarPorUuid($uuid)['status'] === 'cancelled', 'Audited cancellation failed');
    expectArchitecture($states() === ['confirmed_by_policy', 'cancelled'], 'Cancellation decision missing');
    // The target was empty. Each of the three synthetic syncs must have its own batch audit.
    $batches = $db->table('sigra_ingestion_batches')->select('id, summary')->get()->getResultArray();
    expectArchitecture(count($batches) === 3, 'Expected three synthetic ingestion audits');
    foreach ($batches as $batch) {
        $summary = json_decode($batch['summary'], true, 512, JSON_THROW_ON_ERROR);
        expectArchitecture($summary['sources'] === ['SGC' => 1], 'Unexpected ingestion source');
    }
    $fixtureBatches = array_column($batches, 'id');
} finally {
    $db->transStart();
    if (isset($fixtureBatches)) {
        $db->table('sigra_ingestion_batches')->whereIn('id', $fixtureBatches)->delete();
    }
    $row = $db->table('red_alerts')->where('source_id', $event)->get()->getRowArray();
    if ($row) {
        $db->table('red_alert_deliveries')->where('red_alert_id', $row['id'])->delete();
        $db->table('sigra_alert_decisions')->where('candidate_id', 'alert:' . $row['alert_uuid'])->delete();
        $db->table('red_alerts')->where('id', $row['id'])->delete();
    }
    $db->table('red_devices')->where('device_uuid', $device)->delete();
    $db->table('seismic_events')->where('external_id', $event)->delete();
    expectArchitecture($db->transComplete(), 'Alert fixture cleanup failed');
}
echo "MySQL: alert/audit atomicity, fail-closed delivery and cancellation passed.\n";
