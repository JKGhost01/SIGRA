<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(2);
require_once __DIR__ . '/connection.php';

$database = (string) getenv('SIGRA_TEST_DATABASE');
$db = testConnection($database);
$tables = $db->query('SHOW TABLES')->fetch_all(MYSQLI_NUM);
$action = $argv[1] ?? '';
if ($action === 'check-clean') {
    $expected = $database === 'sigra_source_test' ? 9 : 8;
    if (count($tables) !== $expected) throw new RuntimeException("Unexpected tables in $database");
    foreach ($tables as [$table]) {
        if ($database === 'sigra_source_test' && $table === 'migrations') continue;
        if (!preg_match('/^[a-z_]+$/D', $table) || $db->query("SELECT 1 FROM `$table` LIMIT 1")->num_rows) {
            throw new RuntimeException("Unexpected data in $database.$table");
        }
    }
    echo "$database has no remaining fixtures.\n";
    exit;
}
if ($tables) throw new LogicException("Refusing to modify nonempty $database");
if ($action === 'preflight') {
    echo "$database is empty.\n";
    exit;
}
if ($database !== 'sigra_azyron_test' || $action !== 'install-target') {
    throw new LogicException('Target DDL requires an empty sigra_azyron_test');
}

// The approved file contains eight plain CREATE TABLE statements. Never run a reset or source DDL here.
$sql = file_get_contents(dirname(__DIR__, 2) . '/docs/migration/TARGET_SCHEMA.sql');
$statements = array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', $sql))));
if (count($statements) !== 8) throw new LogicException('Expected eight target tables');
foreach ($statements as $statement) {
    if (!preg_match('/^CREATE TABLE [a-z_]+ \(/', $statement)) throw new LogicException('Unexpected target DDL');
}
foreach ($statements as $statement) $db->query($statement);
echo "Approved target schema installed.\n";
