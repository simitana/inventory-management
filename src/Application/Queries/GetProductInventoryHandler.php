<?php

declare(strict_types=1);

namespace Application\Queries;

final class GetProductInventoryHandler
{
    public function __construct(private ProductInventoryReaderInterface $reader)
    {
    }

    public function handle(GetProductInventoryQuery $query): ?ProductInventoryView
    {
        return $this->reader->find($query->productId);
    }
}
