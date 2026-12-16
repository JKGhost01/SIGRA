<?php
declare(strict_types=1);
namespace App\Controllers;

final class RedAlerts extends BaseController
{
    public function list(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alerts', 'list', $args);
    }

    public function create(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alerts', 'create', $args);
    }

    public function delete(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alerts', 'delete', $args);
    }

    public function edit(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alerts', 'edit', $args);
    }

    public function view(string ...$args): mixed
    {
        return $this->dispatchEntity('red_alerts', 'view', $args);
    }
}
