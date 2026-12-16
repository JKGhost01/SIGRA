<?php
declare(strict_types=1);
namespace App\Controllers;

final class RedDetections extends BaseController
{
    public function list(string ...$args): mixed
    {
        return $this->dispatchEntity('red_detections', 'list', $args);
    }

    public function create(string ...$args): mixed
    {
        return $this->dispatchEntity('red_detections', 'create', $args);
    }

    public function delete(string ...$args): mixed
    {
        return $this->dispatchEntity('red_detections', 'delete', $args);
    }

    public function edit(string ...$args): mixed
    {
        return $this->dispatchEntity('red_detections', 'edit', $args);
    }

    public function view(string ...$args): mixed
    {
        return $this->dispatchEntity('red_detections', 'view', $args);
    }
}
