<?php

declare(strict_types=1);

namespace Application\Handlers;

use Application\Commands\AdjustStockCommand;
use Domain\Exceptions\ProductNotFoundException;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class AdjustStockHandler
{
    public function __construct(private ProductRepositoryInterface $products)
    {
    }

    public function handle(AdjustStockCommand $command): void
    {
        $productId = ProductId::fromString($command->productId);
        $product = $this->products->find($productId);

        if ($product === null) {
            throw ProductNotFoundException::withId($productId);
        }

        $product->adjustStock(
            WarehouseId::fromString($command->warehouseId),
            new Quantity($command->quantity),
            MovementDirection::fromString($command->direction),
            MovementReason::fromString($command->reason),
            $command->referenceId
        );

        $this->products->save($product);
    }
}
