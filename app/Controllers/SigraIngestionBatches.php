<?php
declare(strict_types=1);
namespace App\Controllers;

final class SigraIngestionBatches extends BaseController
{
    public function list(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_ingestion_batches', 'list', $args);
    }

    public function create(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_ingestion_batches', 'create', $args);
    }

    public function delete(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_ingestion_batches', 'delete', $args);
    }

    public function edit(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_ingestion_batches', 'edit', $args);
    }

    public function view(string ...$args): mixed
    {
        return $this->dispatchEntity('sigra_ingestion_batches', 'view', $args);
    }
}
