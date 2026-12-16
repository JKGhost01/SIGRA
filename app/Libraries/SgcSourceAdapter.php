<?php

declare(strict_types=1);

namespace App\Libraries;

final class SgcSourceAdapter implements \App\Libraries\SeismicSource
{
    public function __construct(private readonly \App\Libraries\SgcClient $client) {}
    public function name(): string { return 'SGC'; }
    public function fetch(): array
    {
        try { return $this->client->obtenerEventos(); }
        catch (\RuntimeException $error) { throw new \App\Libraries\SourceUnavailable($this->name(), $error); }
    }
}
