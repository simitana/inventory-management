<?php

declare(strict_types=1);

namespace Application\Queries;

final class GetStockMovementsHandler
{
    public function __construct(private StockMovementReaderInterface $reader)
    {
    }

    /**
     * @return StockMovementView[]
     */
    public function handle(GetStockMovementsQuery $query): array
    {
        return $this->reader->search($query);
    }
}
