<?php
declare(strict_types=1);
defined('APPPATH') || exit;
if (!empty($internal)) throw new LogicException('Unauthorized operation');
return str_starts_with($action ?? '', 'api-') ? $this->apiFailure(401,'Acceso no autorizado.')
    : $this->response->setStatusCode(403)->setBody(esc(lang('Sigra.denyAccessTitle')));
