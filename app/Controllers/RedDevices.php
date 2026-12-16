<?php
declare(strict_types=1);
namespace App\Controllers;

final class RedDevices extends BaseController
{
    public function list(string ...$args): mixed
    {
        return $this->dispatchEntity('red_devices', 'list', $args);
    }

    public function create(string ...$args): mixed
    {
        return $this->dispatchEntity('red_devices', 'create', $args);
    }

    public function delete(string ...$args): mixed
    {
        return $this->dispatchEntity('red_devices', 'delete', $args);
    }

    public function edit(string ...$args): mixed
    {
        return $this->dispatchEntity('red_devices', 'edit', $args);
    }

    public function view(string ...$args): mixed
    {
        return $this->dispatchEntity('red_devices', 'view', $args);
    }
}
