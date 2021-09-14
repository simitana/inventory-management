<?php

declare(strict_types=1);

namespace Domain\Entities;

use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\StockMovementId;
use Domain\ValueObjects\WarehouseId;

final class StockMovement
{
    public function __construct(
        private StockMovementId $id,
        private ProductId $productId,
        private WarehouseId $warehouseId,
        private Quantity $quantity,
        private MovementDirection $direction,
        private MovementReason $reason,
        private ?string $referenceId,
        private \DateTimeImmutable $occurredAt
    ) {
    }

    public function id(): StockMovementId
    {
        return $this->id;
    }

    public function productId(): ProductId
    {
        return $this->productId;
    }

    public function warehouseId(): WarehouseId
    {
        return $this->warehouseId;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function direction(): MovementDirection
    {
        return $this->direction;
    }

    public function reason(): MovementReason
    {
        return $this->reason;
    }

    public function referenceId(): ?string
    {
        return $this->referenceId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
