<?php

declare(strict_types=1);

/** Shared by the test CLI, CGI and direct mysqli checks. Never use the workspace .env. */
function testConnectionSettings(string $database): array
{
    if (!in_array($database, ['sigra_source_test', 'sigra_azyron_test'], true)
        || getenv('SIGRA_TEST_DATABASE') !== $database) {
        throw new LogicException('Unexpected integration test database');
    }
    $directory = realpath(getenv('SIGRA_TEST_WRITEPATH') ?: '');
    if (!$directory || dirname($directory) !== realpath(sys_get_temp_dir())
        || !str_starts_with(basename($directory), 'sigra-') || !is_writable($directory)) {
        throw new LogicException('Expected a temporary SIGRA test directory');
    }
    $user = getenv('SIGRA_TEST_USER');
    $password = getenv('SIGRA_TEST_PASSWORD');
    $port = getenv('SIGRA_TEST_PORT');
    if (!$user || strtolower($user) === 'root' || $password === false || $password === ''
        || !filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])) {
        throw new LogicException('Dedicated test account and valid port required');
    }
    // CGI and Spark use the application connection. They must reach the same server as the fixtures.
    if (getenv('SIGRA_LOCAL_USER') !== $user || getenv('SIGRA_LOCAL_PASSWORD') !== $password
        || getenv('SIGRA_LOCAL_PORT') !== $port) {
        throw new LogicException('Inconsistent test connection settings');
    }
    return ['hostname' => '127.0.0.1', 'username' => $user, 'password' => $password,
        'database' => $database, 'port' => (int) $port];
}

function testConnection(string $database): mysqli
{
    $settings = testConnectionSettings($database);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli($settings['hostname'], $settings['username'], $settings['password'],
        $settings['database'], $settings['port']);
    $db->set_charset('utf8mb4');
    if ($db->query('SELECT DATABASE()')->fetch_row()[0] !== $database) {
        throw new LogicException('Wrong test database selected');
    }
    return $db;
}
