<?php

namespace App\Exceptions;

use RuntimeException;

class IllegalReturnStatusException extends RuntimeException
{
    public function __construct(string $currentStatus, string $targetStatus)
    {
        parent::__construct(
            "Transisi status retur dari '{$currentStatus}' ke '{$targetStatus}' tidak diizinkan."
        );
    }
}
