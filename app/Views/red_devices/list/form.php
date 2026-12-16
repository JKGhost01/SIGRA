<?php
defined('APPPATH') || exit;
return isset($json) ? $this->response->setJSON($json) : view('App\Modules\SensorNetwork\Presentation\Views\red\index',$data);
