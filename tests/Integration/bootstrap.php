<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(2);
require_once __DIR__ . '/connection.php';
$testDatabase = (string) getenv('SIGRA_TEST_DATABASE');
$settings = testConnectionSettings($testDatabase);

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
require FCPATH . 'app/Config/Paths.php';
require FCPATH . 'system/Boot.php';
$paths = new Config\Paths();
$paths->writableDirectory = getenv('SIGRA_TEST_WRITEPATH');
$paths->envDirectory = $paths->writableDirectory . '/no-dotenv-' . bin2hex(random_bytes(8));
CodeIgniter\Boot::bootConsole($paths);
require dirname(__DIR__) . '/bootstrap.php';
$config = config(Config\Database::class);
$config->defaultGroup = 'default';
$config->default = $settings + $config->default;
expectArchitecture(db_connect()->query('SELECT DATABASE() AS db')->getRow()->db === $testDatabase,
    'Wrong integration database');
