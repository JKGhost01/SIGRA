<?php

declare(strict_types=1);

namespace App\Libraries;

interface Clock
{
    public function now(): \DateTimeImmutable;
}
