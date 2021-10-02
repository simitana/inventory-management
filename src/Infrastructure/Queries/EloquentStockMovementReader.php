<?php

declare(strict_types=1);

namespace Infrastructure\Queries;

use Application\Queries\GetStockMovementsQuery;
use Application\Queries\StockMovementReaderInterface;
use Application\Queries\StockMovementView;
use Infrastructure\Persistence\Eloquent\StockMovementRecord;

final class EloquentStockMovementReader implements StockMovementReaderInterface
{
    public function search(GetStockMovementsQuery $query): array
    {
        $builder = StockMovementRecord::query()
            ->where('product_id', $query->productId)
            ->orderByDesc('occurred_at')
            ->limit($query->limit);

        if ($query->warehouseId !== null) {
            $builder->where('warehouse_id', $query->warehouseId);
        }

        return $builder->get()
            ->map(function (StockMovementRecord $movement) {
                return new StockMovementView(
                    $movement->product_id,
                    $movement->warehouse_id,
                    (int) $movement->quantity,
                    $movement->direction,
                    $movement->reason,
                    $movement->reference_id,
                    $movement->occurred_at
                );
            })
            ->all();
    }
}
