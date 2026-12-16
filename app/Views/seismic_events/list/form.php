<?php
defined('APPPATH') || exit;
return isset($json) ? $this->response->setJSON($json) : view($template,$data);
