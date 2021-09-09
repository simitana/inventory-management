<?php

declare(strict_types=1);

namespace Domain\Exceptions;

use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class InsufficientStockException extends DomainException
{
    public static function forWithdrawal(
        ProductId $productId,
        WarehouseId $warehouseId,
        Quantity $available,
        Quantity $requested
    ): self {
        return new self(sprintf(
            'Cannot withdraw %d units of product %s from warehouse %s: only %d available.',
            $requested->value(),
            $productId->value(),
            $warehouseId->value(),
            $available->value()
        ));
    }
}
