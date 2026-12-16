<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseService;
use App\Libraries\{ReportPolicy, ReportValidator};

class Services extends BaseService
{
    public static function sigraClock(bool $getShared = true): \App\Libraries\Clock
    {
        if ($getShared) return static::getSharedInstance('sigraClock');
        return new \App\Libraries\SystemClock();
    }
    public static function reportPolicy(?CitizenReports $config = null): ReportPolicy
    {
        $c = $config ?? config(CitizenReports::class);
        return new ReportPolicy($c->maxAgeHours, $c->pendingHours, $c->retentionDays,
            $c->matchSeconds, $c->matchKm, $c->minParticipants, $c->hourlyLimit, $c->dailyLimit, $c->hashKey);
    }
    public static function reportValidator(bool $getShared = true, ?CitizenReports $config = null): ReportValidator
    {
        if ($getShared && $config === null) return static::getSharedInstance('reportValidator');
        return new ReportValidator(static::reportPolicy($config), new \DateTimeZone(date_default_timezone_get()));
    }
    public static function seismicSources(): array
    {
        $q = config(Quakes::class); $sources = [];
        if ($q->sgcEnabled) $sources[] = new \App\Libraries\SgcSourceAdapter(new \App\Libraries\SgcClient(config(Sgc::class)));
        if ($q->globalEnabled) $sources[] = new \App\Libraries\UsgsSourceAdapter(new \App\Libraries\UsgsClient($q));
        if ($q->emscEnabled) $sources[] = new \App\Libraries\AdditionalGeoJsonSource('EMSC', $q);
        if ($q->geonetEnabled) $sources[] = new \App\Libraries\AdditionalGeoJsonSource('GEONET', $q);
        if ($q->geofonEnabled) $sources[] = new \App\Libraries\AdditionalGeoJsonSource('GEOFON', $q);
        if ($q->ingvEnabled) $sources[] = new \App\Libraries\AdditionalGeoJsonSource('INGV', $q);
        if (ENVIRONMENT==='development' && env('SIGRA_LOCAL_FIXTURE',false)===true && db_connect()->database==='sigra_azyron_test') {
            $sources=[require ROOTPATH.'tests/Azyron/source.php'];
        }
        return $sources;
    }
    public static function mobileRelease(bool $getShared = true): \App\Libraries\GithubMobileRelease
    {
        if ($getShared) return static::getSharedInstance('mobileRelease');
        return new \App\Libraries\GithubMobileRelease(WRITEPATH . 'cache/github', static::sigraClock());
    }
    public static function providerHealth(bool $getShared = true): \App\Libraries\FileProviderHealth
    {
        if ($getShared) return static::getSharedInstance('providerHealth');
        $q = config(Quakes::class);
        return new \App\Libraries\FileProviderHealth(
            WRITEPATH . 'cache/providers', [
                'SGC' => ['url' => config(Sgc::class)->feedUrl, 'enabled' => $q->sgcEnabled],
                'USGS' => ['url' => $q->usgsEndpoint, 'enabled' => $q->globalEnabled],
                'EMSC' => ['url' => $q->emscEndpoint, 'enabled' => $q->emscEnabled],
                'GEONET' => ['url' => $q->geonetEndpoint, 'enabled' => $q->geonetEnabled],
                'GEOFON' => ['url' => $q->geofonEndpoint, 'enabled' => $q->geofonEnabled],
                'INGV' => ['url' => $q->ingvEndpoint, 'enabled' => $q->ingvEnabled],
            ], static::sigraClock());
    }
}
