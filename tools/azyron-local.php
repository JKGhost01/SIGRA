<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
chdir(dirname(__DIR__));
if (!is_file('app/Commands/ArchitectureAudit.php')) throw new RuntimeException('Wrong branch');
if (!is_file('.env')) {
    $config = <<<'ENV'
CI_ENVIRONMENT = development
app.baseURL = 'http://127.0.0.1:18741/'
app.indexPage = ''
red.fcmEnabled = false
legal.responsible = 'PRUEBA LOCAL'
legal.email = 'prueba@example.invalid'
legal.city = 'Local'
legal.address = 'Laboratorio'
legal.phone = '0000'
SIGRA_LOCAL_FIXTURE = true
ENV;
    foreach (['sgc','global','emsc','geonet','geofon','ingv'] as $key) $config.="\nquakes.".$key."Enabled = false";
    $config.="\nAPP_API_TOKEN = ".bin2hex(random_bytes(32))."\nreports.hashKey = ".bin2hex(random_bytes(32))."\n";
    $file=fopen('.env','xb');
    if (!$file || fwrite($file,$config)!==strlen($config)) throw new RuntimeException('Could not initialize local settings');
    fclose($file);
}
if (!preg_match('/^SIGRA_LOCAL_FIXTURE = true\s*$/m',file_get_contents('.env'))) throw new RuntimeException('Local fixture required');
if (!is_file('vendor/autoload.php')) throw new RuntimeException('Install composer.lock first');
if (!is_file('public/assets/azyron/leaflet/leaflet.js')) throw new RuntimeException('Run node tools/azyron-assets.js');
function launchLocal(array $args) {
    $process=proc_open([PHP_BINARY,...$args], [], $pipes);
    if (!$process) throw new RuntimeException('Process unavailable');
    return $process;
}
if (proc_close(launchLocal(['spark','architecture:audit']))!==0) exit(2);
if (in_array('--check',$argv,true)) exit(0);
if (proc_close(launchLocal(['tools/azyron-sync.php','--once']))!==0) exit(3);
$server=launchLocal(['-S','127.0.0.1:18741','-t','public']);
usleep(400000);
if (!proc_get_status($server)['running']) exit(4);
$sync=launchLocal(['tools/azyron-sync.php']);
register_shutdown_function(static function () use ($server,$sync) {
    foreach ([$sync,$server] as $child) if (proc_get_status($child)['running']) proc_terminate($child);
});
echo "SIGRA LOCAL http://127.0.0.1:18741/sismos?map=leaflet\n";
while (proc_get_status($server)['running'] && proc_get_status($sync)['running']) sleep(1);
