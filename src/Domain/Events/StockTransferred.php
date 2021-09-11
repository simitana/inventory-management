<?php

declare(strict_types=1);

namespace Domain\Events;

use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\WarehouseId;

final class StockTransferred implements DomainEvent
{
    private \DateTimeImmutable $occurredAt;

    public function __construct(
        public ProductId $productId,
        public WarehouseId $sourceWarehouseId,
        public WarehouseId $destinationWarehouseId,
        public Quantity $quantity,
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
            'source_warehouse_id' => $this->sourceWarehouseId->value(),
            'destination_warehouse_id' => $this->destinationWarehouseId->value(),
            'quantity' => $this->quantity->value(),
        ];
    }
}
