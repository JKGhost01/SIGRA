<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'seismic_events.list') return require __DIR__.'/deny.php';
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
use App\Shared\Http\ApiInput;
use App\Modules\SeismicCatalog\Http\Requests\ListEventsRequest;
use App\Modules\SeismicCatalog\Http\Resources\SeismicEventResource;
use App\Modules\Alerting\Domain\MagnitudeDisplay;

use App\Modules\SeismicCatalog\Presentation\ViewModels\ListEventsViewModel;
switch ($action) {
case 'global':
return redirect()->to(site_url('sismos'),301);
case 'catalog':
$vm = ListEventsViewModel::fromResult(service('listEvents')->recent());
        $mapSettings = config(\Config\SeismicMap::class);
        $mapEngine = $mapSettings->engine;
        $requestedEngine = $this->request->getGet('map');
        if (in_array($requestedEngine, ['cesium', 'leaflet'], true)) $mapEngine = $requestedEngine;
        $template='App\Modules\SeismicCatalog\Presentation\Views\sismos\list\index';
        $data=[
            'vm' => $vm, 'locale' => $this->request->getLocale(), 'message' => session()->getFlashdata('mensaje'),
            'mapEngine' => $mapEngine, 'mapSettings' => $mapSettings,
        ];
        return require __DIR__.'/form.php';
case 'history':
$ordenes = ['fecha_hora' => lang('Sigra.colDate'), 'magnitud' => lang('Sigra.colMagnitude'),
            'profundidad' => lang('Sigra.colDepth'), 'ubicacion' => lang('Sigra.colLocation'), 'fuente' => lang('Sigra.colSource')];
        $order = $this->request->getGet('orden');
        $orden = is_string($order) && isset($ordenes[$order]) ? $order : 'fecha_hora';
        $direction = $this->request->getGet('direccion');
        $direccion = is_string($direction) && in_array(strtoupper($direction), ['ASC', 'DESC'], true) ? strtoupper($direction) : 'DESC';
        $filtros = [];
        foreach (['desde', 'hasta'] as $key) {
            $value = $this->request->getGet($key);
            $value = is_string($value) ? trim($value) : '';
            $parts = explode('-', $value);
            $filtros[$key] = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
                && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]) ? $value : '';
        }
        $pageValue = $this->request->getGet('page');
        $page = is_string($pageValue) ? filter_var($pageValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $sizeValue = $this->request->getGet('per_page');
        $perPage = is_string($sizeValue) && in_array($sizeValue, ['20', '50', '100'], true) ? (int) $sizeValue : 20;
        $result = service('listHistory')->page($filtros, $orden, $direccion, $page ?: 1, $perPage);
        $pagination = $result->pagination;
        $links = [];
        foreach (array_unique([1, max(1, $pagination->page - 1), $pagination->page, min($pagination->pages, $pagination->page + 1), $pagination->pages]) as $number) {
            $links[$number] = site_url('sismos/historico') . '?' . http_build_query($filtros + [
                'orden' => $orden, 'direccion' => $direccion, 'per_page' => $perPage, 'page' => $number]);
        }
        $template='App\Modules\SeismicCatalog\Presentation\Views\sismos\historico\index';
        $data=[
            'ordenes' => $ordenes, 'orden' => $orden, 'direccion' => $direccion,
            'filtros' => $filtros, 'eventos' => array_map(static fn($dto) => $dto->record, $result->events),
            'pagination' => $pagination, 'pageLinks' => $links,
        ];
        return require __DIR__.'/form.php';
case 'poll':
$refresh = new \App\Modules\SeismicIngestion\Application\DTO\CatalogRefreshResult();
        try {
            $refresh = (new \App\Modules\SeismicIngestion\Infrastructure\Scheduling\FileRefreshCoordinator(WRITEPATH.'cache',300,service('sigraClock'),service('logger')))->read();
        } catch (\Throwable $error) {
            log_message('error', 'Catalog refresh unavailable: {message}', ['message' => $error->getMessage()]);
            $refresh = new \App\Modules\SeismicIngestion\Application\DTO\CatalogRefreshResult(
                errors: ['sync' => 'No se pudo actualizar; se conservan los eventos almacenados.']);
        }
        try {
            $vm = ListEventsViewModel::fromResult(service('listEvents')->recent());
            $events = array_map(static fn(array $event) => $event + ['estado' => 'automatico'], $vm->initialEvents);
            $errorKeys = array_keys($refresh->errors);
            $providerErrors = array_intersect($errorKeys, ['SGC', 'USGS', 'EMSC', 'GEONET', 'GEOFON', 'INGV']);
            $status = match (true) {
                $errorKeys === [] => 'Sigra.apiUpToDate',
                in_array('sync', $errorKeys, true) => 'Sigra.catalogProcessingFailed',
                $providerErrors !== [] => 'Sigra.catalogDegraded',
                $errorKeys === ['reportes'] => 'Sigra.catalogReportsUnavailable',
                default => 'Sigra.catalogProcessingFailed',
            };
            $this->response->setHeader('Cache-Control','no-store, max-age=0');
            $json=[
                'ok' => true, 'synced' => $refresh->synced, 'timestamp' => $refresh->timestamp, 'message' => lang($status),
                'last_success_at' => $refresh->lastSuccessAt,
                'events' => count($events), 'saved' => $refresh->saved, 'sources' => $refresh->sources,
                'errors' => $refresh->errors, 'eventos' => $events,
            ];
            return require __DIR__.'/form.php';
        } catch (\Throwable $error) {
            log_message('error', 'Catalog polling failed: {message}', ['message' => $error->getMessage()]);
            return $this->response->setStatusCode(502)->setJSON(['ok' => false, 'message' => lang('Sigra.apiSyncFailed')]);
        }
case 'api-recent':
            $query = (new ListEventsRequest())->parse($this->request);
            $events = service('listEvents')->handle($query);
            $resource = new SeismicEventResource();
            $json=[
                'status' => 'ok', 'count' => count($events), 'hours' => $query->hours,
                'origin' => $query->latitude !== null ? ['lat' => $query->latitude, 'lng' => $query->longitude, 'radius_km' => $query->radiusKm] : null,
                'generated_at' => date('c'),
                'events' => array_map(fn($event) => $resource->serialize($event, $query->latitude, $query->longitude), $events),
            ];
            return require __DIR__.'/form.php';
case 'api-latest':

case 'api-alerts':
$includeDisplayLevel=$action==='api-alerts';
            [$lat, $lng] = ApiInput::coordinates($this->request->getGet('lat'), $this->request->getGet('lng'));
            $last = service('listEvents')->recent()[0] ?? null;
            $event = $last === null ? null : (new SeismicEventResource())->serialize($last, $lat, $lng);
            $payload = ['status' => 'ok', 'generated_at' => date('c')];
            if ($includeDisplayLevel) {
                $payload['alerta'] = $event['alerta'] ?? 'sin_datos';
                $payload['ultimo'] = $event;
            } else $payload['event'] = $event;
            $json=$payload;
            return require __DIR__.'/form.php';
}
return require __DIR__.'/deny.php';
