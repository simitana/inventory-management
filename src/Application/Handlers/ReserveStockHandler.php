<?php

declare(strict_types=1);

namespace Application\Handlers;

use Application\Commands\ReserveStockCommand;
use Application\Events\DomainEventPublisherInterface;
use Application\Handlers\Concerns\RaisesLowStockAlerts;
use Domain\Exceptions\ProductNotFoundException;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\Services\StockService;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class ReserveStockHandler
{
    use RaisesLowStockAlerts;

    public function __construct(
        private ProductRepositoryInterface $products,
        private StockService $stockService,
        private DomainEventPublisherInterface $events,
        private int $lowStockThreshold
    ) {
    }

    public function handle(ReserveStockCommand $command): void
    {
        $productId = ProductId::fromString($command->productId);
        $product = $this->products->find($productId);

        if ($product === null) {
            throw ProductNotFoundException::withId($productId);
        }

        $warehouseId = WarehouseId::fromString($command->warehouseId);

        $product->reserve(
            $warehouseId,
            new Quantity($command->quantity),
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
