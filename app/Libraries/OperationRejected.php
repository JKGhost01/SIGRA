<?php

declare(strict_types=1);

namespace App\Libraries;

class OperationRejected extends \RuntimeException
{
    public function __construct(string $message, public readonly int $statusCode = 422)
    { parent::__construct($message); }
}
