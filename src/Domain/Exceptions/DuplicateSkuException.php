<?php

declare(strict_types=1);

namespace Domain\Exceptions;

use Domain\ValueObjects\SKU;

final class DuplicateSkuException extends DomainException
{
    public static function forSku(SKU $sku): self
    {
        return new self("A product with SKU {$sku->value()} already exists.");
    }
}
