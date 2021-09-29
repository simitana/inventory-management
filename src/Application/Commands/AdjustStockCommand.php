<?php

declare(strict_types=1);

namespace Application\Commands;

final class AdjustStockCommand
{
    public function __construct(
        public string $productId,
        public string $warehouseId,
        public int $quantity,
        public string $direction,
        public string $reason,
        public ?string $referenceId = null
    ) {
    }
}
