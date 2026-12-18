<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once APPPATH . 'Helpers/azyron_id_helper.php';
$db = db_connect();
expectArchitecture($db->database === 'sigra_azyron_test', 'Unexpected CGI fixture database');
$id = 'QA-http-modular';
$action = $argv[1] ?? '';
if ($action === 'checksum') {
    $tables = $db->listTables();
    sort($tables);
    expectArchitecture(count($tables) === 8, 'Expected the eight AZYRON tables');
    $state = [];
    foreach ($tables as $table) {
        $checksum = $db->query('CHECKSUM TABLE ' . $db->escapeIdentifiers($table) . ' EXTENDED')->getRowArray()['Checksum'];
        expectArchitecture($checksum !== null, 'Missing table checksum');
        $state[$table] = $checksum;
    }
    echo hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    exit;
}
if ($action === 'seed') {
    $db->table('seismic_events')->insert([
        'id' => generateId(), 'external_id' => $id, 'latitude' => 4.6, 'longitude' => -74.1,
        'magnitude' => 4.2, 'depth_km' => 10, 'source' => 'SGC', 'location' => $id, 'status' => 'automatico',
        'occurred_at' => (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        'sgc_metadata' => '{}',
    ]);
    echo "HTTP fixture prepared.\n";
    exit;
}
if ($action !== 'cleanup') {
    throw new InvalidArgumentException('Unknown CGI fixture operation');
}
$db->transStart();
$device = $db->table('red_devices')->where('device_uuid', $id)->get()->getRowArray();
if ($device) {
    // Decisions refer to the public numeric detection ID. The foreign keys use internal IDs.
    $ids = array_column($db->table('red_detections')->select('legacy_id')->where('red_device_id', $device['id'])->get()->getResultArray(), 'legacy_id');
    if ($ids !== []) $db->table('sigra_alert_decisions')->whereIn('candidate_id', array_map(static fn($id) => 'detection:' . $id, $ids))->delete();
    $db->table('red_detections')->where('red_device_id', $device['id'])->delete();
    $db->table('red_alert_deliveries')->where('red_device_id', $device['id'])->delete();
    $db->table('red_devices')->where('id', $device['id'])->delete();
}
$db->table('citizen_reports')->where('place', $id)->delete();
$db->table('seismic_events')->where('external_id', $id)->delete();
expectArchitecture($db->transComplete(), 'CGI fixture cleanup failed');
echo "HTTP fixtures cleaned up.\n";
