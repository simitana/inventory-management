<?php

declare(strict_types=1);

namespace Application\Queries;

final class ProductInventoryView
{
    /**
     * @param  array<string, array{quantity: int, reserved: int, available: int}>  $stockByWarehouse
     */
    public function __construct(
        public string $productId,
        public string $sku,
        public string $name,
        public ?string $barcode,
        public ?string $category,
        public array $stockByWarehouse
    ) {
    }
}
