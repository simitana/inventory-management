<?php

declare(strict_types=1);

namespace Domain\Exceptions;

use Domain\ValueObjects\WarehouseId;

final class WarehouseNotFoundException extends DomainException
{
    public static function withId(WarehouseId $warehouseId): self
    {
        return new self("Warehouse {$warehouseId->value()} was not found.");
    }
}
