<?php

declare(strict_types=1);
namespace App\Libraries;

interface FeedTransport
{
    public function json(string $url, int $timeoutSeconds, array $headers): array;
}
