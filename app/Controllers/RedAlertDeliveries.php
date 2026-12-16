<?php
declare(strict_types=1);
namespace App\Controllers;

final class RedAlertDeliveries extends BaseController
{
    public function list(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alert_deliveries', 'list', $args);
    }

    public function create(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alert_deliveries', 'create', $args);
    }

    public function delete(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alert_deliveries', 'delete', $args);
    }

    public function edit(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alert_deliveries', 'edit', $args);
    }

    public function view(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alert_deliveries', 'view', $args);
    }
}
