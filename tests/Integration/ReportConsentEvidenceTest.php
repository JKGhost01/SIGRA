<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
expectArchitecture(db_connect()->database === 'sigra_azyron_test', 'Unexpected CGI report database');
$reports = db_connect()->table('citizen_reports')->where('place', 'QA-http-modular')->get()->getResultArray();
expectArchitecture(count($reports) === 1, 'Expected exactly one persisted report');
$record = $reports[0];
expectArchitecture(is_array($record) && $record['consent_version'] === '2026-11-20.1', 'Submitted report lacks the accepted policy version');
expectArchitecture(is_string($record['consent_at']) && strtotime($record['consent_at']) !== false, 'Submitted report lacks the server acceptance timestamp');
echo "Report consent evidence: current version and server timestamp persisted in the isolated database.\n";
