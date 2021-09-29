<?php

declare(strict_types=1);

namespace Application\Handlers;

use Application\Commands\CreateProductCommand;
use Domain\Entities\Product;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\Services\StockService;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\SKU;

final class CreateProductHandler
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private StockService $stockService
    ) {
    }

    public function handle(CreateProductCommand $command): ProductId
    {
        $sku = new SKU($command->sku);

        $this->stockService->ensureSkuIsUnique($sku);

        $product = Product::create(
            ProductId::generate(),
            $sku,
            $command->name,
            $command->barcode,
            $command->category
        );

        $this->products->save($product);

        return $product->id();
    }
}
