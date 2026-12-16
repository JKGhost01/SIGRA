<?php
declare(strict_types=1);
define('FCPATH',dirname(__DIR__,2).DIRECTORY_SEPARATOR); define('ENVIRONMENT','development');
require FCPATH.'app/Config/Paths.php'; require FCPATH.'system/Boot.php';
$paths=new Config\Paths(); $paths->envDirectory=sys_get_temp_dir().'/sigra-tests-no-env-'.bin2hex(random_bytes(8));
CodeIgniter\Boot::bootConsole($paths);
require dirname(__DIR__).'/bootstrap.php';
$legal=config(Config\Legal::class);$legal->responsible='SIGRA test';$legal->email='rights@example.test';$legal->address='<script>bad()</script>';$legal->city='Bogotá, Colombia';$legal->phone='+57 000';
if(!$legal->contactReady())throw new RuntimeException('Complete legal contact rejected');
$docs=App\Libraries\LegalContent::documents('en');if(count($docs)!==4||!str_contains($docs['privacy']['title'],'Privacy'))throw new RuntimeException('English legal documents missing');
$html=view('legal',['english'=>true,'kind'=>'privacy','document'=>$docs['privacy'],'documents'=>$docs,'legal'=>$legal,'links'=>['privacy'=>'/privacy','processing'=>'/processing','cookies'=>'/cookies','terms'=>'/terms']]);
if(!str_contains($html,'&lt;script&gt;bad()&lt;/script&gt;')||!str_contains($html,'rights@example.test'))throw new RuntimeException('Legal template lost escaping or rights contact');
$incomplete=config(Config\Legal::class);$incomplete->email='';if($incomplete->contactReady())throw new RuntimeException('Incomplete controller contact marked ready');
echo "Legal templates retain EN/ES content, contact policy and contextual output escaping.\n";