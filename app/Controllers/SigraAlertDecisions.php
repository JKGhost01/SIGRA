<?php
declare(strict_types=1);
namespace App\Controllers;

final class SigraAlertDecisions extends BaseController
{
    public function list(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_alert_decisions', 'list', $args);
    }

    public function create(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_alert_decisions', 'create', $args);
    }

    public function delete(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_alert_decisions', 'delete', $args);
    }

    public function edit(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_alert_decisions', 'edit', $args);
    }

    public function view(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_alert_decisions', 'view', $args);
    }
}
