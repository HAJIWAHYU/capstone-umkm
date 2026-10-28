<?php

namespace App\Exceptions;

use RuntimeException;

class OutOfTariffRangeException extends RuntimeException
{
    public function __construct(int $qty, int $maxAllowed = 110)
    {
        parent::__construct(
            "Total kuantitas produk member ({$qty} pcs) melebihi batas tarif ongkir maksimal ({$maxAllowed} pcs). Hubungi admin untuk penanganan khusus."
        );
    }
}
