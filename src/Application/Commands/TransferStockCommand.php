<?php

declare(strict_types=1);

namespace Application\Commands;

final class TransferStockCommand
{
    public function __construct(
        public string $productId,
        public string $sourceWarehouseId,
        public string $destinationWarehouseId,
        public int $quantity
    ) {
    }
}
