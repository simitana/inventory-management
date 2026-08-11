<?php

declare(strict_types=1);

namespace Application\Handlers;

use Application\Commands\TransferStockCommand;
use Application\Events\DomainEventPublisherInterface;
use Application\Handlers\Concerns\RaisesLowStockAlerts;
use Domain\Exceptions\ProductNotFoundException;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\Services\StockService;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class TransferStockHandler
{
    use RaisesLowStockAlerts;

    public function __construct(
        private ProductRepositoryInterface $products,
        private StockService $stockService,
        private DomainEventPublisherInterface $events,
        private int $lowStockThreshold
    ) {
    }

    public function handle(TransferStockCommand $command): void
    {
        $productId = ProductId::fromString($command->productId);
        $product = $this->products->find($productId);

        if ($product === null) {
            throw ProductNotFoundException::withId($productId);
        }

        $sourceWarehouseId = WarehouseId::fromString($command->sourceWarehouseId);

        $product->transferTo(
            $sourceWarehouseId,
            WarehouseId::fromString($command->destinationWarehouseId),
            new Quantity($command->quantity)
        );

        $this->products->save($product);

        // Only the source warehouse can have dropped below the threshold;
        // the destination's quantity only went up.
        $this->raiseLowStockAlertIfNeeded(
            $this->stockService,
            $this->events,
            $product,
            $sourceWarehouseId,
            $this->lowStockThreshold
        );
    }
}
