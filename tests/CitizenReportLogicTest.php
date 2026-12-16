<?php
declare(strict_types=1);
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
require FCPATH . 'app/Config/Paths.php';
require FCPATH . 'system/Boot.php';
$paths=new Config\Paths(); $paths->envDirectory=sys_get_temp_dir().'/sigra-tests-no-dotenv-'.bin2hex(random_bytes(8));
CodeIgniter\Boot::bootConsole($paths);
require __DIR__.'/bootstrap.php';
use App\Libraries\{CitizenReportMatcher,ReportFormGuard,ReportRejected};
use Config\CitizenReports;
$config=new CitizenReports(); $policy=Config\Services::reportPolicy($config);
$matcher=new CitizenReportMatcher($policy); $validator=Config\Services::reportValidator(false,$config); $checks=0;
function verifyReport(bool $ok,string $message):void{global $checks;if(!$ok)throw new RuntimeException($message);$checks++;}
function rejectedReport(callable $action):void{try{$action();}catch(ReportRejected $e){verifyReport($e->statusCode===422,'Invalid status');return;}throw new RuntimeException('Invalid report accepted');}
$now=time();$event=['id'=>'SGC-test','fuente'=>'SGC','fecha_hora'=>date('Y-m-d H:i:s',$now),'latitud'=>4.6,'longitud'=>-74.1,'citizen_reports_count'=>0];$reports=[];
foreach(range(1,3) as $id)$reports[]=['id'=>$id,'reported_at'=>date('Y-m-d H:i:s',$now),'latitude'=>4.6,'longitude'=>-74.1,'reporter_key'=>'visitor-'.$id,'network_key'=>'network-'.$id,'status'=>'pending','event_id'=>null];
verifyReport($matcher->classify($reports,[])['events']===[],'No SGC catalog');
verifyReport($matcher->classify($reports,[array_replace($event,['fuente'=>'USGS'])])['events']===[],'USGS cannot confirm reports');
verifyReport(count($matcher->classify(array_slice($reports,0,2),[$event])['events'])===0,'Below participant threshold');
$result=$matcher->classify($reports,[$event]);verifyReport($result['events']===[['id'=>'SGC-test','citizen_reports_count'=>3]],'SGC confirmation missing');
verifyReport(array_column($result['reports'],'status')===['confirmed','confirmed','confirmed'],'Report classification missing');
foreach(['network_key','reporter_key'] as $key){$copy=$reports;$copy[2][$key]=$copy[0][$key];verifyReport($matcher->classify($copy,[$event])['events']===[],'Duplicate identity counted');}
verifyReport($matcher->classify($reports,[$event,array_replace($event,['id'=>'SGC-second'])])['events']===[],'Ambiguous event matched');
$bad=$reports;$bad[2]['latitude']=40;verifyReport($matcher->classify($bad,[$event])['events']===[],'Distant report matched');
$input=['latitude'=>'4.6','longitude'=>'-74.1','felt_intensity'=>'7','place'=>'Prueba','reported_at_local'=>date('Y-m-d\TH:i',$now),'source'=>'SGC','status'=>'active'];
$valid=$validator->validate($input,$now);verifyReport($valid['felt_intensity']===7.0&&!isset($valid['source'],$valid['status']),'Untrusted fields survived normalization');
foreach([['latitude',['4.6']],['longitude','181'],['felt_intensity','1e309'],['place','<script>'],['place',str_repeat('a',151)],['reported_at_local',"2026-11-12T10:00\0"],['reported_at_local','2026-02-31T10:10'],['reported_at_local',date('Y-m-d\TH:i',$now-90000)],['reported_at_local',date('Y-m-d\TH:i',$now+600)]] as [$key,$value])rejectedReport(fn()=>$validator->validate(array_replace($input,[$key=>$value]),$now));
$token=ReportFormGuard::issue();verifyReport(!ReportFormGuard::verify(['report_token'=>$token],time()),'Immediate submission passed');
$token=ReportFormGuard::issue();verifyReport(!ReportFormGuard::verify(['report_token'=>$token,'website'=>'spam'],time()+4),'Honeypot passed');
$token=ReportFormGuard::issue();verifyReport(ReportFormGuard::verify(['report_token'=>$token],time()+4),'Valid challenge rejected');verifyReport(!ReportFormGuard::verify(['report_token'=>$token],time()+4),'Replay passed');
echo "$checks report validation, deduplication, evidence matching and form challenge checks passed.\n";