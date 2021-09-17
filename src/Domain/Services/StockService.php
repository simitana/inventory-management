<?php

declare(strict_types=1);

namespace Domain\Services;

use Domain\Entities\Product;
use Domain\Events\LowStockAlertRaised;
use Domain\Exceptions\DuplicateSkuException;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\SKU;
use Domain\ValueObjects\WarehouseId;

final class StockService
{
    public function __construct(private ProductRepositoryInterface $products)
    {
    }

    public function ensureSkuIsUnique(SKU $sku): void
    {
        if ($this->products->existsWithSku($sku)) {
            throw DuplicateSkuException::forSku($sku);
        }
    }

    public function evaluateLowStock(Product $product, WarehouseId $warehouseId, Quantity $threshold): ?LowStockAlertRaised
    {
        $available = $product->availableQuantityAt($warehouseId);

        if ($available->value() > $threshold->value()) {
            return null;
        }

        return new LowStockAlertRaised($product->id(), $warehouseId, $available, $threshold);
    }
}
