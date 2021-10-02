<?php

declare(strict_types=1);

namespace Application\Queries;

interface ProductInventoryReaderInterface
{
    public function find(string $productId): ?ProductInventoryView;
}
