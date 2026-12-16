<?php
declare(strict_types=1);
namespace App\Controllers;

final class CitizenReports extends BaseController
{
    public function list(string ...$args): mixed
    {
        return $this->dispatchEntity('citizen_reports', 'list', $args);
    }

    public function create(string ...$args): mixed
    {
        return $this->dispatchEntity('citizen_reports', 'create', $args);
    }

    public function delete(string ...$args): mixed
    {
        return $this->dispatchEntity('citizen_reports', 'delete', $args);
    }

    public function edit(string ...$args): mixed
    {
        return $this->dispatchEntity('citizen_reports', 'edit', $args);
    }

    public function view(string ...$args): mixed
    {
        return $this->dispatchEntity('citizen_reports', 'view', $args);
    }
}
