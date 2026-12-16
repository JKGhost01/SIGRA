<?php
declare(strict_types=1);
define('FCPATH',dirname(__DIR__).DIRECTORY_SEPARATOR); define('ENVIRONMENT','development');
require FCPATH.'app/Config/Paths.php'; require FCPATH.'system/Boot.php';
$paths=new Config\Paths(); $paths->envDirectory=sys_get_temp_dir().'/sigra-tests-no-env-'.bin2hex(random_bytes(8));
CodeIgniter\Boot::bootConsole($paths);
require __DIR__.'/bootstrap.php';
$response=new CodeIgniter\HTTP\Response(config(Config\App::class));
$result=App\Libraries\ErrorResponder::respond($response,401,'Authentication required','request-local-001',true);
$body=json_decode($result->getBody(),true,512,JSON_THROW_ON_ERROR);
if($result->getStatusCode()!==401||$result->getHeaderLine('X-Request-ID')!=='request-local-001'||($body['error']['code']??'')!=='AUTHENTICATION_REQUIRED'||($body['request_id']??'')!=='request-local-001')throw new RuntimeException('Versioned API error response contract failed');
$legacy=App\Libraries\ErrorResponder::respond(new CodeIgniter\HTTP\Response(config(Config\App::class)),422,'Invalid input','request-local-002',false);
$payload=json_decode($legacy->getBody(),true,512,JSON_THROW_ON_ERROR);
if($legacy->getStatusCode()!==422||($payload['message']??'')!=='Invalid input'||isset($payload['error'],$payload['request_id']))throw new RuntimeException('Legacy API error response contract changed');
echo "API error response versions and request correlation passed.\n";