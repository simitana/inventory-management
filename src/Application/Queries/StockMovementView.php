<?php

declare(strict_types=1);

namespace Application\Queries;

final class StockMovementView
{
    public function __construct(
        public string $productId,
        public string $warehouseId,
        public int $quantity,
        public string $direction,
        public string $reason,
        public ?string $referenceId,
        public \DateTimeImmutable $occurredAt
    ) {
    }
}
