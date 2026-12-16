<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'seismic_events.view') return require __DIR__.'/deny.php';
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
use App\Shared\Http\ApiInput;
use App\Modules\SeismicCatalog\Http\Requests\ListEventsRequest;
use App\Modules\SeismicCatalog\Http\Resources\SeismicEventResource;
use App\Modules\Alerting\Domain\MagnitudeDisplay;

use App\Modules\SeismicCatalog\Presentation\ViewModels\ListEventsViewModel;
if ($action==='api-detail') {
            [$lat, $lng] = ApiInput::coordinates($this->request->getGet('lat'), $this->request->getGet('lng'));
            $event = service('getEvent')->handle($id);
            if ($event === null) return $this->apiFailure(404, lang('Sigra.apiEventNotFound'));
            $json=['status' => 'ok',
                'event' => (new SeismicEventResource())->serialize($event, $lat, $lng), 'generated_at' => date('c')];
            return require __DIR__.'/form.php';
}
$event = service('getEvent')->handle($id);
        if ($event === null) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $template='App\Modules\SeismicCatalog\Presentation\Views\sismos\detail\index';
        $data=['datos' => $event->record];
        return require __DIR__.'/form.php';
