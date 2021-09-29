<?php

declare(strict_types=1);

namespace Application\Handlers;

use Application\Commands\ReleaseStockReservationCommand;
use Domain\Exceptions\ProductNotFoundException;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class ReleaseStockReservationHandler
{
    public function __construct(private ProductRepositoryInterface $products)
    {
    }

    public function handle(ReleaseStockReservationCommand $command): void
    {
        $productId = ProductId::fromString($command->productId);
        $product = $this->products->find($productId);

        if ($product === null) {
            throw ProductNotFoundException::withId($productId);
        }

        $product->releaseReservation(
            WarehouseId::fromString($command->warehouseId),
            new Quantity($command->quantity),
            $command->referenceId
        );

        $this->products->save($product);
    }
}
