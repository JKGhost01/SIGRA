<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'seismic_events.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (!empty($internal)) {
    if (!AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    $events=$values[0];
    return $owner->transaction(function () use ($owner,$events) {
        $q = config(\Config\Quakes::class);
        $aliases = [];
        if ($q->dedupeCrossSource) {
            $consolidator = new \App\Modules\SeismicIngestion\Domain\Services\CatalogConsolidator(
                new \App\Modules\SeismicIngestion\Domain\Services\EventDeduplicator($q->dedupeSeconds, $q->dedupeDistanceKm, $q->dedupeMagnitudeDelta));
            $result = $consolidator->consolidate($owner->obtenerParaConsolidar($events, $q->dedupeSeconds), $events);
            $events = $result['events'];
            $aliases = $result['aliases'];
        }
        $saved = $owner->guardarEventos($events);
        foreach ($aliases as $alias=>$canonical) {
            if ($alias===$canonical) continue;
            $pair=\azyronPersist($owner,'link', (string)$alias,(string)$canonical);
            if ($pair) {
                \azyronPersist(new \App\Models\CitizenReports(),'reassign',...$pair);
                \azyronPersist($owner,'recount', $pair[1]);
            }
        }
        return $saved;
    });
}
return require __DIR__.'/deny.php';
