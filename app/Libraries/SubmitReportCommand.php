<?php

declare(strict_types=1);

namespace App\Libraries;

final readonly class SubmitReportCommand
{
    public function __construct(public array $input, public string $visitor, public string $ip, public ?string $consentVersion = null) {}
}
