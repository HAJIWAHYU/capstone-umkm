<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(int $requestedQty, int $availableStock, ?string $productName = null)
    {
        $productInfo = ! empty($productName) ? " untuk produk '{$productName}'" : '';
        parent::__construct(
            "Stok tidak mencukupi{$productInfo}. Permintaan: {$requestedQty} pcs, Stok tersedia: {$availableStock} pcs."
        );
    }
}
