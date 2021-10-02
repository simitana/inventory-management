<?php

declare(strict_types=1);

namespace Application\Queries;

final class GetStockMovementsQuery
{
    public function __construct(
        public string $productId,
        public ?string $warehouseId = null,
        public int $limit = 50
    ) {
    }
}
