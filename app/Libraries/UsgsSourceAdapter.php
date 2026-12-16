<?php

declare(strict_types=1);

namespace App\Libraries;

final class UsgsSourceAdapter implements \App\Libraries\SeismicSource
{
    public function __construct(private readonly \App\Libraries\UsgsClient $client) {}
    public function name(): string { return 'USGS'; }
    public function fetch(): array
    {
        try { return $this->client->obtenerEventos(); }
        catch (\RuntimeException $error) { throw new \App\Libraries\SourceUnavailable($this->name(), $error); }
    }
}
