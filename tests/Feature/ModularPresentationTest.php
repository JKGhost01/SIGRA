<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
$root=dirname(__DIR__,2); $routes=file_get_contents($root.'/app/Config/Routes.php');
expectArchitecture(str_contains($routes,"SeismicEvents::list/catalog"),'Catalog route is not centrally dispatched');
expectArchitecture(str_contains($routes,"SeismicEvents::view/detail/\$1"),'Detail route is not centrally dispatched');
expectArchitecture(str_contains(file_get_contents($root.'/app/Views/seismic_events/list/form.php'),'modules/seismic-map/catalog.js'),'Central catalog lost map assets');
expectArchitecture(is_file($root.'/app/Templates/acerca-de.php')&&is_file($root.'/app/Templates/app-movil.php')&&is_file($root.'/app/Templates/legal.php'),'Central legal and system templates missing');
expectArchitecture(!is_dir($root.'/app/Modules')&&!is_dir($root.'/app/Shared'),'Parallel application trees remain');
echo "Centralized catalog presentation, map assets and legal/system templates preserved.\n";