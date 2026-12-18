<?php

// The application boot and route/filter stack, with workspace .env deliberately excluded.
if (PHP_SAPI !== 'cgi-fcgi') {
    exit(1);
}
$writable = getenv('SIGRA_TEST_WRITEPATH');
if (getenv('SIGRA_TEST_DATABASE') !== false || $writable !== false) {
    require_once dirname(__DIR__) . '/Integration/connection.php';
    testConnectionSettings('sigra_azyron_test');
    if (!$writable || !is_dir($writable) || !in_array(getenv('SIGRA_TEST_PUBLIC_ROOT'), ['0', '1'], true)) {
        throw new LogicException('Missing isolated CGI test directory or root mode');
    }
} else {
    // Standalone negative HTTP tests must never connect to a local database.
    putenv('SIGRA_LOCAL_PORT=1');
    putenv('SIGRA_LOCAL_USER=sigra_test');
    putenv('SIGRA_LOCAL_PASSWORD=');
}
$projectRoot = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;
define('FCPATH', $projectRoot . (getenv('SIGRA_TEST_PUBLIC_ROOT') === '1' ? 'public/' : ''));
foreach (getenv() as $key => $value) {
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}
require $projectRoot . 'app/Config/Paths.php';
$paths = new Config\Paths();
if ($writable) $paths->writableDirectory = $writable;
$paths->envDirectory = sys_get_temp_dir() . '/sigra-http-tests-no-dotenv-' . bin2hex(random_bytes(8));
require $paths->systemDirectory . '/Boot.php';
exit(CodeIgniter\Boot::bootWeb($paths));
