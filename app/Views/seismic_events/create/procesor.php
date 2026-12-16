<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'seismic_events.create') return require __DIR__.'/deny.php';
if (empty($validated)) return require __DIR__.'/deny.php';
if (isset($job)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    $clock=service('sigraClock');
    $q=config(\Config\Quakes::class);
    $coordinator=new \App\Libraries\FileRefreshCoordinator(WRITEPATH.'cache',max(300,$q->cacheSeconds),$clock,service('logger'));
    $force=ENVIRONMENT==='development' && env('SIGRA_LOCAL_FIXTURE',false)===true && (bool)getenv('SIGRA_LOCAL_EVENT');
    return $coordinator->runIfDue(static function () use ($clock,$q): array {
        $logger=service('logger');
        $audit=new \App\Models\SigraIngestionBatches();
        $sources=\Config\Services::seismicSources();
        $deduplicate=$q->dedupeCrossSource;
        $deduplicator=new \App\Libraries\EventDeduplicator($q->dedupeSeconds,$q->dedupeDistanceKm,$q->dedupeMagnitudeDelta);
        $startTime = $clock?->now() ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $batchId = bin2hex(random_bytes(16));
        $started = microtime(true);
        $batches = []; $errors = [];
        foreach ($sources as $source) $batches[$source->name()] = [];
        foreach ($sources as $source) {
            try { $batches[$source->name()] = $source->fetch(); }
            catch (\App\Libraries\SourceUnavailable $error) {
                $errors[$source->name()] = 'Fuente temporalmente no disponible.';
                $cause = $error;
                while ($cause->getPrevious() !== null) $cause = $cause->getPrevious();
                $logger->error('Ingestion {source}: {message}', ['source' => $source->name(), 'message' => $cause->getMessage()]);
            }
        }
        $events = []; $decisions = [];
        foreach ($batches as $batch) {
            if ($deduplicate) {
                $correlation = $deduplicator->correlate($batch, $events);
                $events = array_merge($correlation['reference'], $correlation['unique']);
                $decisions = array_merge($decisions, $correlation['decisions']);
            } else {
                $events = array_merge($events, $batch);
            }
        }
        $saved = 0;
        if ($events !== [] || $errors === []) {
            // External calls have finished before any catalog transaction starts.
            $saved = ($events===[]?0:azyronPersist(new \App\Models\SeismicEvents(),'guardarEventos',$events));
            try { azyronTask('reconcile',['now'=>time()]); }
            catch (\Throwable $error) {
                $errors['reportes'] = 'No se pudieron contrastar los reportes ciudadanos.';
                $logger->error('Report reconciliation: {message}', ['message' => $error->getMessage()]);
            }
        }
        \azyronPersist($audit,'record', [
            'batch_id' => $batchId, 'started_at_utc' => $startTime->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'finished_at_utc' => ($clock?->now() ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000), 'saved_count' => $saved,
            'summary' => json_encode(['sources' => array_map('count', $batches), 'failed_sources' => array_keys($errors),
                'correlations' => $decisions], JSON_THROW_ON_ERROR),
        ]);
        foreach ($events as $event) {
            $timestamp = strtotime((string) ($event['fecha_hora'] ?? ''));
            if (($event['fuente'] ?? '') !== 'SGC' || $timestamp === false || $timestamp < time() - 900) continue;
            try { azyronTask('official',$event); }
            catch (\Throwable $error) { $logger->error('Official notification failed: {message}', ['message' => $error->getMessage()]); }
        }
        $logger->info('Ingestion batch {batch_id}', [
            'batch_id' => $batchId, 'module' => 'SeismicIngestion', 'operation' => 'SyncEvents',
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'sources' => array_map('count', $batches), 'saved' => $saved,
            'correlations' => count($decisions), 'failed_sources' => array_keys($errors),
        ]);
        return ['eventos' => $events, 'guardados' => $saved,
            'fuentes' => array_map('count', $batches), 'errores' => $errors];
    },$force);
}
if (!empty($internal)) {
    if (!\App\Libraries\AzyronAccess::permits($permission)) return require __DIR__.'/deny.php';
    $events=$values[0];
    return $owner->transaction(function () use ($owner,$events) {
        $q = config(\Config\Quakes::class);
        $aliases = [];
        if ($q->dedupeCrossSource) {
            $consolidator = new \App\Libraries\CatalogConsolidator(
                new \App\Libraries\EventDeduplicator($q->dedupeSeconds, $q->dedupeDistanceKm, $q->dedupeMagnitudeDelta));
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
