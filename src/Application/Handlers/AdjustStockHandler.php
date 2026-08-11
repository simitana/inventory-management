<?php

declare(strict_types=1);

namespace Application\Handlers;

use Application\Commands\AdjustStockCommand;
use Application\Events\DomainEventPublisherInterface;
use Application\Handlers\Concerns\RaisesLowStockAlerts;
use Domain\Exceptions\ProductNotFoundException;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\Services\StockService;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class AdjustStockHandler
{
    use RaisesLowStockAlerts;

    public function __construct(
        private ProductRepositoryInterface $products,
        private StockService $stockService,
        private DomainEventPublisherInterface $events,
        private int $lowStockThreshold
    ) {
    }

    public function handle(AdjustStockCommand $command): void
    {
        $productId = ProductId::fromString($command->productId);
        $product = $this->products->find($productId);

        if ($product === null) {
            throw ProductNotFoundException::withId($productId);
        }

        $warehouseId = WarehouseId::fromString($command->warehouseId);

        $product->adjustStock(
            $warehouseId,
            new Quantity($command->quantity),
            MovementDirection::fromString($command->direction),
            MovementReason::fromString($command->reason),
            $command->referenceId
        );

        $this->products->save($product);

        $this->raiseLowStockAlertIfNeeded(
            $this->stockService,
            $this->events,
            $product,
            $warehouseId,
            $this->lowStockThreshold
        );
    }
}
