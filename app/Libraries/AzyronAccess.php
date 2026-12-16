<?php

declare(strict_types=1);
namespace App\Libraries;

final class AzyronAccess
{
    private static ?string $flow=null;

    public static function during(string $flow, callable $operation): mixed
    {
        if (self::$flow!==null) throw new \LogicException('Nested entry');
        if (in_array($flow,['red:estado','sigra:sync','sigra:alert-cancel','red:limpiar','sigra:db-optimize'],true)) {
            if (PHP_SAPI!=='cli' || ($_SERVER['argv'][1]??'')!==$flow || basename($_SERVER['argv'][0]??'')!=='spark') {
                throw new \LogicException('CLI entry required');
            }
        } elseif (!in_array($flow,['api-registro','api-deteccion','api-estado','api-desactivar','report'],true)
            || PHP_SAPI==='cli' || service('request')->getMethod()!=='POST') {
            throw new \LogicException('Invalid HTTP entry');
        }
        if (PHP_SAPI!=='cli') {
            $entry=match ($flow) {
                'api-registro'=>'red_devices.create',
                'api-deteccion'=>'red_detections.create',
                'api-estado','api-desactivar'=>'red_devices.edit',
                'report'=>'citizen_reports.create',
            };
            if (!azyronHttp($entry,$flow,service('request'))) throw new \LogicException('Access revoked');
        }
        self::$flow=$flow;
        try { return $operation(); }
        finally { self::$flow=null; }
    }

    public static function canRun(string $job): bool
    {
        return match (self::$flow) {
            'red:estado'=>$job==='statistics',
            'sigra:sync'=>in_array($job,['synchronize','reconcile','official','deliver'],true),
            'sigra:alert-cancel'=>$job==='cancel',
            'report'=>$job==='reconcile',
            'api-deteccion'=>in_array($job,['evaluate','deliver'],true),
            default=>false,
        };
    }

    public static function permits(string $permission): bool
    {
        if ((azyronPermissions()[$permission]??'deny')!=='restricted') return false;
        $alerts=['red_alerts.create','red_alerts.edit','sigra_alert_decisions.create','red_alert_deliveries.create','red_alert_deliveries.edit'];
        $reports=['citizen_reports.edit','citizen_reports.delete','seismic_events.edit'];
        $grants=match(self::$flow) {
            'red:estado'=>['red_devices.list'],
            'sigra:sync'=>[...$alerts,...$reports,'sigra_ingestion_batches.create','seismic_events.create'],
            'sigra:alert-cancel'=>['red_alerts.edit','sigra_alert_decisions.create'],
            'red:limpiar','sigra:db-optimize'=>['red_devices.delete','red_alerts.edit','red_alerts.delete','red_detections.delete','red_alert_deliveries.delete',self::$flow==='sigra:db-optimize'?'seismic_events.delete':''],
            'api-registro'=>['red_devices.create','red_devices.edit'],
            'api-estado','api-desactivar'=>['red_devices.edit'],
            'api-deteccion'=>[...$alerts,'red_devices.edit','red_detections.create','red_detections.edit'],
            'report'=>[...$reports,'citizen_reports.create'],
            default=>[],
        };
        return in_array($permission,$grants,true);
    }
}
