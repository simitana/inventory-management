<?php

declare(strict_types=1);

namespace Application\Handlers\Concerns;

use Application\Events\DomainEventPublisherInterface;
use Domain\Entities\Product;
use Domain\Services\StockService;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

/**
 * Shared by handlers whose command can lower a product's available
 * quantity in a warehouse (stock out, reservation, transfer out). After
 * the aggregate is saved, they ask the Domain whether the new level
 * breaches the configured threshold and, if so, publish the alert.
 */
trait RaisesLowStockAlerts
{
    private function raiseLowStockAlertIfNeeded(
        StockService $stockService,
        DomainEventPublisherInterface $events,
        Product $product,
        WarehouseId $warehouseId,
        int $threshold
    ): void {
        $alert = $stockService->evaluateLowStock($product, $warehouseId, new Quantity($threshold));

        if ($alert !== null) {
            $events->publish($alert);
        }
    }
}
