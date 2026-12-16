<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__,2).'/app/Helpers/azyron_access_helper.php';
$root=dirname(__DIR__,2); $app=$root.'/app';
expectArchitecture(!is_dir($app.'/Modules'),'Legacy functional module tree still exists');
expectArchitecture(!is_dir($app.'/Shared'),'Legacy shared parallel layer still exists');
expectArchitecture(!is_dir($root.'/legacy/app'),'Legacy application archive remains');
foreach(['CitizenReportService.php','RedNetworkService.php','QuakeSyncService.php'] as $wrapper)expectArchitecture(!is_file($app.'/Libraries/'.$wrapper),'Legacy use-case facade '.$wrapper.' remains');
$files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($app)); $count=0;
foreach($files as $file){if($file->getExtension()!=='php')continue;$src=file_get_contents($file->getPathname());
    expectArchitecture(!preg_match('/App\\\\(?:Modules|Shared)\\\\/', $src),$file->getPathname().': legacy namespace dependency');
    $count++;
}
expectArchitecture(count(azyronPermissions())===40,'Expected 40 operation permissions');
$models=glob($app.'/Models/*.php'); $controllers=glob($app.'/Controllers/*.php');
expectArchitecture(count($models)===8,'Expected eight individual models');
expectArchitecture(count($controllers)===9,'Expected eight entity controllers and BaseController');
$routes=file_get_contents($app.'/Config/Routes.php');
expectArchitecture(!str_contains($routes,'Modules/Routes.php')&&!str_contains($routes,'App\\Modules\\'),'Routes must use centralized entity controllers');
foreach(['seismic_events','citizen_reports','red_devices','red_detections','red_alerts','red_alert_deliveries','sigra_ingestion_batches','sigra_alert_decisions'] as $table){
    foreach(['list','create','delete','edit','view'] as $op){$base="$app/Views/$table/$op";
        foreach(['index.php','deny.php','form.php','validator.php','procesor.php'] as $name)expectArchitecture(is_file($base.'/'.$name),"Missing $table.$op/$name");
    }
}
echo "Architecture: $count active PHP files use the centralized MVC tree; no parallel module/shared namespace, 8 models, 8 entity controllers, 40 operations and 200 view files.\n";