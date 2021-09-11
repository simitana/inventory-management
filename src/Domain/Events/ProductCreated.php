<?php

declare(strict_types=1);

namespace Domain\Events;

use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\SKU;

final class ProductCreated implements DomainEvent
{
    private \DateTimeImmutable $occurredAt;

    public function __construct(
        public ProductId $productId,
        public SKU $sku,
        public string $name,
        public ?string $barcode = null,
        public ?string $category = null,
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
            'sku' => $this->sku->value(),
            'name' => $this->name,
            'barcode' => $this->barcode,
            'category' => $this->category,
        ];
    }
}
