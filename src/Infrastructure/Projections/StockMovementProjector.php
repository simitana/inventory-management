<?php

declare(strict_types=1);

namespace Infrastructure\Projections;

use Domain\Events\DomainEvent;
use Domain\Events\StockAdjusted;
use Domain\Events\StockTransferred;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Illuminate\Support\Str;
use Infrastructure\Persistence\Eloquent\StockMovementRecord;

final class StockMovementProjector
{
    public function project(DomainEvent $event): void
    {
        if ($event instanceof StockAdjusted) {
            $this->recordAdjustment($event);
        } elseif ($event instanceof StockTransferred) {
            $this->recordTransfer($event);
        }
    }

    private function recordAdjustment(StockAdjusted $event): void
    {
        StockMovementRecord::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $event->productId->value(),
            'warehouse_id' => $event->warehouseId->value(),
            'quantity' => $event->quantity->value(),
            'direction' => $event->direction->value(),
            'reason' => $event->reason->value(),
            'reference_id' => $event->referenceId,
            'occurred_at' => $event->occurredAt(),
        ]);
    }

    private function recordTransfer(StockTransferred $event): void
    {
        StockMovementRecord::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $event->productId->value(),
            'warehouse_id' => $event->sourceWarehouseId->value(),
            'quantity' => $event->quantity->value(),
            'direction' => MovementDirection::outbound()->value(),
            'reason' => MovementReason::transfer()->value(),
            'reference_id' => $event->destinationWarehouseId->value(),
            'occurred_at' => $event->occurredAt(),
        ]);

        StockMovementRecord::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $event->productId->value(),
            'warehouse_id' => $event->destinationWarehouseId->value(),
            'quantity' => $event->quantity->value(),
            'direction' => MovementDirection::inbound()->value(),
            'reason' => MovementReason::transfer()->value(),
            'reference_id' => $event->sourceWarehouseId->value(),
            'occurred_at' => $event->occurredAt(),
        ]);
    }
}
