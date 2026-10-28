<?php

namespace App\Exceptions;

use RuntimeException;

class ImmutableEarningException extends RuntimeException
{
    public function __construct(int $earningId, string $reason = '')
    {
        $message = "Tagihan pendapatan #{$earningId} telah berstatus SUDAH_DIBAYAR dan tidak dapat diubah";
        if ($reason) {
            $message .= " ({$reason})";
        }
        $message .= ". Koreksi hanya dapat dilakukan melalui mekanisme penyesuaian khusus (adjustment).";

        parent::__construct($message);
    }
}
