<?php
declare(strict_types=1);
defined('APPPATH') || exit;
        return view('App\Modules\CitizenReports\Presentation\Views\reports\create\form', [
            'datos' => $datos, 'errores' => $errores, 'privacyVersion' => config(\Config\Legal::class)->policyVersion,
            'privacyContactReady' => config(\Config\Legal::class)->contactReady(), 'reportToken' => \App\Libraries\ReportFormGuard::issue(),
        ]);
