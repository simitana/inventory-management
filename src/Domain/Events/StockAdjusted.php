<?php

declare(strict_types=1);

namespace Domain\Events;

use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class StockAdjusted implements DomainEvent
{
    private \DateTimeImmutable $occurredAt;

    public function __construct(
        public ProductId $productId,
        public WarehouseId $warehouseId,
        public Quantity $quantity,
        public MovementDirection $direction,
        public MovementReason $reason,
        public ?string $referenceId = null,
        ?\DateTimeImmutable $occurredAt = null
    ) {
        $this->occurredAt = $occurredAt ?? new \DateTimeImmutable();
    }

    public function aggregateId(): string
    {
        return $this->productId->value();
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function toPayload(): array
    {
        return [
            'product_id' => $this->productId->value(),
            'warehouse_id' => $this->warehouseId->value(),
            'quantity' => $this->quantity->value(),
            'direction' => $this->direction->value(),
            'reason' => $this->reason->value(),
            'reference_id' => $this->referenceId,
        ];
    }
}
