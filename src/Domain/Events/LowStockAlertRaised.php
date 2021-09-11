<?php

declare(strict_types=1);

namespace Domain\Events;

use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class LowStockAlertRaised implements DomainEvent
{
    private \DateTimeImmutable $occurredAt;

    public function __construct(
        public ProductId $productId,
        public WarehouseId $warehouseId,
        public Quantity $currentQuantity,
        public Quantity $threshold,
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
            'current_quantity' => $this->currentQuantity->value(),
            'threshold' => $this->threshold->value(),
        ];
    }
}
