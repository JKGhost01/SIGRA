<?php

declare(strict_types=1);

namespace App\Libraries;

final class SystemClock implements \App\Libraries\Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable("now", new \DateTimeZone("UTC"));
    }
}
