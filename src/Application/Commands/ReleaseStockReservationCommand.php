<?php

declare(strict_types=1);

namespace Application\Commands;

final class ReleaseStockReservationCommand
{
    public function __construct(
        public string $productId,
        public string $warehouseId,
        public int $quantity,
        public string $referenceId
    ) {
    }
}
