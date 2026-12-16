<?php

declare(strict_types=1);

namespace App\Modules\SeismicCatalog\Infrastructure\Persistence;

final class CiEventWriter implements \App\Modules\SeismicCatalog\Application\Contracts\EventWriter
{
    public function __construct(private readonly \App\Models\SeismicEvents $model) {}
    public function save(array $events): int
    {
        if ($events === []) return 0;
        return \azyronPersist($this->model,'guardarEventos',$events);
    }
}
