<?php

declare(strict_types=1);

namespace Application\Commands;

final class CreateProductCommand
{
    public function __construct(
        public string $sku,
        public string $name,
        public ?string $barcode = null,
        public ?string $category = null
    ) {
    }
}
