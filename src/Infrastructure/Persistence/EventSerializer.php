<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Domain\Events\DomainEvent;
use Domain\Events\LowStockAlertRaised;
use Domain\Events\ProductCreated;
use Domain\Events\StockAdjusted;
use Domain\Events\StockReservationReleased;
use Domain\Events\StockReserved;
use Domain\Events\StockTransferred;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\SKU;
use Domain\ValueObjects\WarehouseId;

final class EventSerializer
{
    private const TYPES_BY_CLASS = [
        ProductCreated::class => 'product_created',
        StockAdjusted::class => 'stock_adjusted',
        StockReserved::class => 'stock_reserved',
        StockReservationReleased::class => 'stock_reservation_released',
        StockTransferred::class => 'stock_transferred',
        LowStockAlertRaised::class => 'low_stock_alert_raised',
    ];

    public function typeFor(DomainEvent $event): string
    {
        $class = get_class($event);

        if (! isset(self::TYPES_BY_CLASS[$class])) {
            throw new \RuntimeException("No serialization type registered for event [{$class}].");
        }

        return self::TYPES_BY_CLASS[$class];
    }

    public function payloadFor(DomainEvent $event): array
    {
        return $event->toPayload();
    }

    public function hydrate(string $type, array $payload, \DateTimeImmutable $occurredAt): DomainEvent
    {
        switch ($type) {
            case 'product_created':
                return new ProductCreated(
                    ProductId::fromString($payload['product_id']),
                    new SKU($payload['sku']),
                    $payload['name'],
                    $payload['barcode'],
                    $payload['category'],
                    $occurredAt
                );
            case 'stock_adjusted':
                return new StockAdjusted(
                    ProductId::fromString($payload['product_id']),
                    WarehouseId::fromString($payload['warehouse_id']),
                    new Quantity($payload['quantity']),
                    MovementDirection::fromString($payload['direction']),
                    MovementReason::fromString($payload['reason']),
                    $payload['reference_id'],
                    $occurredAt
                );
            case 'stock_reserved':
                return new StockReserved(
                    ProductId::fromString($payload['product_id']),
                    WarehouseId::fromString($payload['warehouse_id']),
                    new Quantity($payload['quantity']),
                    $payload['reference_id'],
                    $occurredAt
                );
            case 'stock_reservation_released':
                return new StockReservationReleased(
                    ProductId::fromString($payload['product_id']),
                    WarehouseId::fromString($payload['warehouse_id']),
                    new Quantity($payload['quantity']),
                    $payload['reference_id'],
                    $occurredAt
                );
            case 'stock_transferred':
                return new StockTransferred(
                    ProductId::fromString($payload['product_id']),
                    WarehouseId::fromString($payload['source_warehouse_id']),
                    WarehouseId::fromString($payload['destination_warehouse_id']),
                    new Quantity($payload['quantity']),
                    $occurredAt
                );
            case 'low_stock_alert_raised':
                return new LowStockAlertRaised(
                    ProductId::fromString($payload['product_id']),
                    WarehouseId::fromString($payload['warehouse_id']),
                    new Quantity($payload['current_quantity']),
                    new Quantity($payload['threshold']),
                    $occurredAt
                );
            default:
                throw new \RuntimeException("No event class registered for type [{$type}].");
        }
    }
}
