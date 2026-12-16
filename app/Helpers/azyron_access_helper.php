<?php
declare(strict_types=1);

function azyronPermissions(): array
{
    return [
        'seismic_events.list'=>'public',
        'seismic_events.create'=>'restricted',
        'seismic_events.delete'=>'restricted',
        'seismic_events.edit'=>'restricted',
        'seismic_events.view'=>'public',
        'citizen_reports.list'=>'restricted',
        'citizen_reports.create'=>'restricted',
        'citizen_reports.delete'=>'restricted',
        'citizen_reports.edit'=>'restricted',
        'citizen_reports.view'=>'deny',
        'red_devices.list'=>'restricted',
        'red_devices.create'=>'restricted',
        'red_devices.delete'=>'restricted',
        'red_devices.edit'=>'restricted',
        'red_devices.view'=>'restricted',
        'red_detections.list'=>'restricted',
        'red_detections.create'=>'restricted',
        'red_detections.delete'=>'restricted',
        'red_detections.edit'=>'restricted',
        'red_detections.view'=>'deny',
        'red_alerts.list'=>'restricted',
        'red_alerts.create'=>'restricted',
        'red_alerts.delete'=>'restricted',
        'red_alerts.edit'=>'restricted',
        'red_alerts.view'=>'restricted',
        'red_alert_deliveries.list'=>'restricted',
        'red_alert_deliveries.create'=>'restricted',
        'red_alert_deliveries.delete'=>'restricted',
        'red_alert_deliveries.edit'=>'restricted',
        'red_alert_deliveries.view'=>'restricted',
        'sigra_ingestion_batches.list'=>'deny',
        'sigra_ingestion_batches.create'=>'restricted',
        'sigra_ingestion_batches.delete'=>'deny',
        'sigra_ingestion_batches.edit'=>'deny',
        'sigra_ingestion_batches.view'=>'deny',
        'sigra_alert_decisions.list'=>'deny',
        'sigra_alert_decisions.create'=>'restricted',
        'sigra_alert_decisions.delete'=>'deny',
        'sigra_alert_decisions.edit'=>'deny',
        'sigra_alert_decisions.view'=>'deny',
    ];
}

/** Match only fixed route arguments supplied by the CI router. */
function azyronHttp(string $permission, string $action, object $request): bool
{
    if ((azyronPermissions()[$permission] ?? 'deny')==='deny') return false;
    $verb=strtoupper($request->getMethod());
    $allowed=match ($permission) {
        'seismic_events.list'=>['home','language','about','mobile','privacy','cookies','terms','processing','api-health','catalog','history','global','poll','api-recent','api-latest','api-alerts'],
        'seismic_events.view'=>['detail','api-detail'],
        'red_devices.list'=>['panel','api-config','api-health','api-red'],
        'red_alerts.list'=>['api-nearby'],
        'red_devices.create'=>['api-registro'],
        'red_devices.edit'=>['api-estado','api-desactivar'],
        'red_detections.create'=>['api-deteccion'],
        'citizen_reports.create'=>['report'],
        default=>[],
    };
    if (!in_array($action,$allowed,true)) return false;
    if ($action==='report') return $verb==='GET'||($verb==='POST' && \App\Filters\CitizenReportGuard::passed($request));
    if ($verb!==(str_ends_with($permission,'.list')||str_ends_with($permission,'.view')?'GET':'POST')) return false;
    if (!str_starts_with($action,'api-') || $permission==='red_devices.list' || $action==='api-health') return true;
    $mode=str_starts_with($permission,'seismic_events.')?'catalog':'network';
    return (new \App\Filters\ApiAuthentication())->before($request,[$mode])===null;
}

/** The outer operation holds its authority only for synchronous dependent writes. */
function azyronPersist(object $owner, string $method, mixed ...$values): mixed
{
    $permission=match($owner::class.'::'.$method) {
        \App\Models\RedDevices::class.'::insert'=>'red_devices.create',
        \App\Models\RedDevices::class.'::update'=>'red_devices.edit',
        \App\Models\RedDevices::class.'::purge'=>'red_devices.delete',
        \App\Models\RedDetections::class.'::insert'=>'red_detections.create',
        \App\Models\RedDetections::class.'::assignCluster'=>'red_detections.edit',
        \App\Models\RedDetections::class.'::purge'=>'red_detections.delete',
        \App\Models\RedAlerts::class.'::insert'=>'red_alerts.create',
        \App\Models\RedAlerts::class.'::update'=>'red_alerts.edit',
        \App\Models\RedAlerts::class.'::expirarVencidas'=>'red_alerts.edit',
        \App\Models\RedAlerts::class.'::purge'=>'red_alerts.delete',
        \App\Models\RedAlertDeliveries::class.'::insert'=>'red_alert_deliveries.create',
        \App\Models\RedAlertDeliveries::class.'::update'=>'red_alert_deliveries.edit',
        \App\Models\RedAlertDeliveries::class.'::purge'=>'red_alert_deliveries.delete',
        \App\Models\CitizenReports::class.'::insert'=>'citizen_reports.create',
        \App\Models\CitizenReports::class.'::updateReports'=>'citizen_reports.edit',
        \App\Models\CitizenReports::class.'::reassign'=>'citizen_reports.edit',
        \App\Models\CitizenReports::class.'::expireAndPurge'=>'citizen_reports.delete',
        \App\Models\SeismicEvents::class.'::guardarEventos'=>'seismic_events.create',
        \App\Models\SeismicEvents::class.'::link'=>'seismic_events.edit',
        \App\Models\SeismicEvents::class.'::recount'=>'seismic_events.edit',
        \App\Models\SeismicEvents::class.'::updateCounts'=>'seismic_events.edit',
        \App\Models\SeismicEvents::class.'::purge'=>'seismic_events.delete',
        \App\Models\SigraAlertDecisions::class.'::record'=>'sigra_alert_decisions.create',
        \App\Models\SigraIngestionBatches::class.'::record'=>'sigra_ingestion_batches.create',
        default=>throw new LogicException('Unknown model operation'),
    };
    if (!\App\Libraries\AzyronAccess::permits($permission)) throw new LogicException('Operation not authorized');
    $internal=true;
    return require APPPATH.'Views/'.str_replace('.','/',$permission).'/index.php';
}


function azyronValues(string $method,array $values): bool
{
    $first=$values[0]??null;
    $id=static fn($value)=>is_string($value)&&preg_match('/^[0-9A-F]{13}$/D',$value);
    return match($method) {
        'update'=>is_int($first)&&$first>0&&is_array($values[1]??null),
        'insert','record'=>is_array($first)&&$first!==[]&&!isset($first['id'])&&!isset($first['legacy_id']),
        'updateCounts','updateReports','guardarEventos'=>is_array($first),
        'recount'=>$id($first),
        'reassign'=>$id($first)&&$id($values[1]??null),
        'link'=>is_string($first)&&is_string($values[1]??null)&&$first!==$values[1],
        'assignCluster'=>is_array($first)&&is_int($values[1]??null)&&$values[1]>0,
        'expireAndPurge'=>is_string($first)&&is_string($values[1]??null)&&strtotime($values[1])>0&&strtotime($values[1])<time(),
        'purge'=>is_int($first)&&$first>0,
        'expirarVencidas'=>$values===[],
        default=>false,
    };
}


/** Trusted call sites only. Neither the route nor the payload selects a job. */
function azyronTask(string $job, array $input=[]): mixed
{
    $permission=match ($job) {
        'synchronize'=>'seismic_events.create',
        'reconcile'=>'citizen_reports.edit',
        'evaluate','official'=>'red_alerts.create',
        'deliver'=>'red_alert_deliveries.create',
        'cancel'=>'red_alerts.edit',
        'statistics'=>'red_devices.list',
        default=>throw new LogicException('Unknown operation'),
    };
    if (!\App\Libraries\AzyronAccess::canRun($job) || !\App\Libraries\AzyronAccess::permits($permission)) {
        throw new LogicException('Operation is not allowed in this context');
    }
    return require APPPATH.'Views/'.str_replace('.','/',$permission).'/index.php';
}

function sigraTransaction(): \App\Libraries\CiTransactionManager { return new \App\Libraries\CiTransactionManager(db_connect()); }
