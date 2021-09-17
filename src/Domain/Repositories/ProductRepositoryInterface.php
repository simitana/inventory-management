<?php

declare(strict_types=1);

namespace Domain\Repositories;

use Domain\Entities\Product;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\SKU;

interface ProductRepositoryInterface
{
    public function save(Product $product): void;

    public function find(ProductId $id): ?Product;

    public function existsWithSku(SKU $sku): bool;
}
