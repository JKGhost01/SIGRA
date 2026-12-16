<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (($permission ?? '') !== 'seismic_events.view') return require __DIR__.'/deny.php';
if (!azyronHttp($permission,$action,$this->request)) return require __DIR__.'/deny.php';
use App\Libraries\ApiInput;
use App\Libraries\ListEventsRequest;
use App\Libraries\SeismicEventResource;
use App\Libraries\MagnitudeDisplay;

use App\Libraries\ListEventsViewModel;
if ($action==='api-detail') {
            [$lat, $lng] = ApiInput::coordinates($this->request->getGet('lat'), $this->request->getGet('lng'));
            $event = (new \App\Models\SeismicEvents())->get($id);
            if ($event === null) return $this->apiFailure(404, lang('Sigra.apiEventNotFound'));
            $json=['status' => 'ok',
                'event' => (new SeismicEventResource())->serialize($event, $lat, $lng), 'generated_at' => date('c')];
            return require __DIR__.'/form.php';
}
$event = (new \App\Models\SeismicEvents())->get($id);
        if ($event === null) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $data=['datos' => $event->record];
        return require __DIR__.'/form.php';
