<?php

declare(strict_types=1);

namespace App\Libraries;


interface RefreshCoordinator
{
    /** @param callable(): array $operation The registered ingestion use case. */
    public function runIfDue(callable $operation, bool $force = false): CatalogRefreshResult;
}
