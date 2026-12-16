<?php
defined('APPPATH') || exit;
return $this->response->setJSON(['status'=>'ok','server_time_ms'=>(int)round(microtime(true)*1000),'alerts'=>$alerts]);
