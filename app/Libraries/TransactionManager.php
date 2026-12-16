<?php

declare(strict_types=1);

namespace App\Libraries;

interface TransactionManager
{
    public function run(callable $action): mixed;
}
