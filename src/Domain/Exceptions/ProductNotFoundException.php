<?php

declare(strict_types=1);

namespace Domain\Exceptions;

use Domain\ValueObjects\ProductId;

final class ProductNotFoundException extends DomainException
{
    public static function withId(ProductId $productId): self
    {
        return new self("Product {$productId->value()} was not found.");
    }
}
