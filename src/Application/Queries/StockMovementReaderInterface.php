<?php

declare(strict_types=1);

namespace Application\Queries;

interface StockMovementReaderInterface
{
    /**
     * @return StockMovementView[]
     */
    public function search(GetStockMovementsQuery $query): array;
}
