<?php

declare(strict_types=1);

namespace Application\Handlers;

use Application\Commands\TransferStockCommand;
use Domain\Exceptions\ProductNotFoundException;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class TransferStockHandler
{
    public function __construct(private ProductRepositoryInterface $products)
    {
    }

    public function handle(TransferStockCommand $command): void
    {
        $productId = ProductId::fromString($command->productId);
        $product = $this->products->find($productId);

        if ($product === null) {
            throw ProductNotFoundException::withId($productId);
        }

        $product->transferTo(
            WarehouseId::fromString($command->sourceWarehouseId),
            WarehouseId::fromString($command->destinationWarehouseId),
            new Quantity($command->quantity)
        );

        $this->products->save($product);
    }
}
