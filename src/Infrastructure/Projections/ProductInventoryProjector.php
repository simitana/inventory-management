<?php

declare(strict_types=1);

namespace Infrastructure\Projections;

use Domain\Events\DomainEvent;
use Domain\Events\ProductCreated;
use Domain\Events\StockAdjusted;
use Domain\Events\StockReservationReleased;
use Domain\Events\StockReserved;
use Domain\Events\StockTransferred;
use Domain\ValueObjects\MovementDirection;
use Infrastructure\Persistence\Eloquent\ProductInventoryRecord;
use Infrastructure\Persistence\Eloquent\WarehouseStockLevelRecord;

final class ProductInventoryProjector
{
    public function project(DomainEvent $event): void
    {
        if ($event instanceof ProductCreated) {
            $this->applyProductCreated($event);
        } elseif ($event instanceof StockAdjusted) {
            $this->applyStockAdjusted($event);
        } elseif ($event instanceof StockReserved) {
            $this->applyStockReserved($event);
        } elseif ($event instanceof StockReservationReleased) {
            $this->applyStockReservationReleased($event);
        } elseif ($event instanceof StockTransferred) {
            $this->applyStockTransferred($event);
        }
    }

    private function applyProductCreated(ProductCreated $event): void
    {
        ProductInventoryRecord::query()->create([
            'product_id' => $event->productId->value(),
            'sku' => $event->sku->value(),
            'name' => $event->name,
            'barcode' => $event->barcode,
            'category' => $event->category,
        ]);
    }

    private function applyStockAdjusted(StockAdjusted $event): void
    {
        $level = $this->stockLevelFor($event->productId->value(), $event->warehouseId->value());

        $delta = $event->direction->equals(MovementDirection::inbound())
            ? $event->quantity->value()
            : -$event->quantity->value();

        $level->increment('quantity', $delta);
    }

    private function applyStockReserved(StockReserved $event): void
    {
        $this->stockLevelFor($event->productId->value(), $event->warehouseId->value())
            ->increment('reserved', $event->quantity->value());
    }

    private function applyStockReservationReleased(StockReservationReleased $event): void
    {
        $this->stockLevelFor($event->productId->value(), $event->warehouseId->value())
            ->decrement('reserved', $event->quantity->value());
    }

    private function applyStockTransferred(StockTransferred $event): void
    {
        $this->stockLevelFor($event->productId->value(), $event->sourceWarehouseId->value())
            ->decrement('quantity', $event->quantity->value());

        $this->stockLevelFor($event->productId->value(), $event->destinationWarehouseId->value())
            ->increment('quantity', $event->quantity->value());
    }

    private function stockLevelFor(string $productId, string $warehouseId): WarehouseStockLevelRecord
    {
        return WarehouseStockLevelRecord::query()->firstOrCreate(
            ['product_id' => $productId, 'warehouse_id' => $warehouseId],
            ['quantity' => 0, 'reserved' => 0]
        );
    }
}
