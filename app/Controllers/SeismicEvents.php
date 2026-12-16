<?php
declare(strict_types=1);
namespace App\Controllers;

final class SeismicEvents extends BaseController
{
    public function list(string ...$args): mixed
    {
        return $this->dispatchEntity('seismic_events', 'list', $args);
    }

    public function create(string ...$args): mixed
    {
        return $this->dispatchEntity('seismic_events', 'create', $args);
    }

    public function delete(string ...$args): mixed
    {
        return $this->dispatchEntity('seismic_events', 'delete', $args);
    }

    public function edit(string ...$args): mixed
    {
        return $this->dispatchEntity('seismic_events', 'edit', $args);
    }

    public function view(string ...$args): mixed
    {
        return $this->dispatchEntity('seismic_events', 'view', $args);
    }
}
