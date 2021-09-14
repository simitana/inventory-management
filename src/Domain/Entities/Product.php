<?php

declare(strict_types=1);

namespace Domain\Entities;

use Domain\Events\DomainEvent;
use Domain\Events\ProductCreated;
use Domain\Events\StockAdjusted;
use Domain\Events\StockReservationReleased;
use Domain\Events\StockReserved;
use Domain\Events\StockTransferred;
use Domain\Exceptions\InsufficientStockException;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\SKU;
use Domain\ValueObjects\WarehouseId;

final class Product
{
    private ProductId $id;

    /** @var array<string, Quantity> */
    private array $stockByWarehouse = [];

    /** @var array<string, Quantity> */
    private array $reservedByWarehouse = [];

    /** @var DomainEvent[] */
    private array $recordedEvents = [];

    private ?SKU $sku = null;

    private string $name = '';

    private ?string $barcode = null;

    private ?string $category = null;

    private function __construct(ProductId $id)
    {
        $this->id = $id;
    }

    public static function create(
        ProductId $id,
        SKU $sku,
        string $name,
        ?string $barcode = null,
        ?string $category = null
    ): self {
        $product = new self($id);
        $product->recordThat(new ProductCreated($id, $sku, $name, $barcode, $category));

        return $product;
    }

    /**
     * @param  iterable<DomainEvent>  $events
     */
    public static function reconstituteFromEvents(ProductId $id, iterable $events): self
    {
        $product = new self($id);

        foreach ($events as $event) {
            $product->apply($event);
        }

        return $product;
    }

    public function adjustStock(
        WarehouseId $warehouseId,
        Quantity $quantity,
        MovementDirection $direction,
        MovementReason $reason,
        ?string $referenceId = null
    ): void {
        if ($direction->equals(MovementDirection::outbound())) {
            $this->assertSufficientStock($warehouseId, $quantity);
        }

        $this->recordThat(new StockAdjusted(
            $this->id,
            $warehouseId,
            $quantity,
            $direction,
            $reason,
            $referenceId
        ));
    }

    public function reserve(WarehouseId $warehouseId, Quantity $quantity, string $referenceId): void
    {
        $this->assertSufficientAvailableStock($warehouseId, $quantity);

        $this->recordThat(new StockReserved($this->id, $warehouseId, $quantity, $referenceId));
    }

    public function releaseReservation(WarehouseId $warehouseId, Quantity $quantity, string $referenceId): void
    {
        $this->recordThat(new StockReservationReleased($this->id, $warehouseId, $quantity, $referenceId));
    }

    public function transferTo(WarehouseId $source, WarehouseId $destination, Quantity $quantity): void
    {
        $this->assertSufficientStock($source, $quantity);

        $this->recordThat(new StockTransferred($this->id, $source, $destination, $quantity));
    }

    private function assertSufficientStock(WarehouseId $warehouseId, Quantity $quantity): void
    {
        $available = $this->quantityAt($warehouseId);

        if (! $available->isGreaterThanOrEqualTo($quantity)) {
            throw InsufficientStockException::forWithdrawal($this->id, $warehouseId, $available, $quantity);
        }
    }

    private function assertSufficientAvailableStock(WarehouseId $warehouseId, Quantity $quantity): void
    {
        $available = $this->availableQuantityAt($warehouseId);

        if (! $available->isGreaterThanOrEqualTo($quantity)) {
            throw InsufficientStockException::forWithdrawal($this->id, $warehouseId, $available, $quantity);
        }
    }

    private function recordThat(DomainEvent $event): void
    {
        $this->apply($event);
        $this->recordedEvents[] = $event;
    }

    private function apply(DomainEvent $event): void
    {
        match (true) {
            $event instanceof ProductCreated => $this->applyProductCreated($event),
            $event instanceof StockAdjusted => $this->applyStockAdjusted($event),
            $event instanceof StockReserved => $this->applyStockReserved($event),
            $event instanceof StockReservationReleased => $this->applyStockReservationReleased($event),
            $event instanceof StockTransferred => $this->applyStockTransferred($event),
            default => null,
        };
    }

    private function applyProductCreated(ProductCreated $event): void
    {
        $this->sku = $event->sku;
        $this->name = $event->name;
        $this->barcode = $event->barcode;
        $this->category = $event->category;
    }

    private function applyStockAdjusted(StockAdjusted $event): void
    {
        $key = $event->warehouseId->value();
        $current = $this->stockByWarehouse[$key] ?? Quantity::zero();

        $this->stockByWarehouse[$key] = $event->direction->equals(MovementDirection::inbound())
            ? $current->add($event->quantity)
            : $current->subtract($event->quantity);
    }

    private function applyStockReserved(StockReserved $event): void
    {
        $key = $event->warehouseId->value();
        $current = $this->reservedByWarehouse[$key] ?? Quantity::zero();

        $this->reservedByWarehouse[$key] = $current->add($event->quantity);
    }

    private function applyStockReservationReleased(StockReservationReleased $event): void
    {
        $key = $event->warehouseId->value();
        $current = $this->reservedByWarehouse[$key] ?? Quantity::zero();

        $this->reservedByWarehouse[$key] = $current->subtract($event->quantity);
    }

    private function applyStockTransferred(StockTransferred $event): void
    {
        $sourceKey = $event->sourceWarehouseId->value();
        $destinationKey = $event->destinationWarehouseId->value();

        $sourceStock = $this->stockByWarehouse[$sourceKey] ?? Quantity::zero();
        $destinationStock = $this->stockByWarehouse[$destinationKey] ?? Quantity::zero();

        $this->stockByWarehouse[$sourceKey] = $sourceStock->subtract($event->quantity);
        $this->stockByWarehouse[$destinationKey] = $destinationStock->add($event->quantity);
    }

    public function quantityAt(WarehouseId $warehouseId): Quantity
    {
        return $this->stockByWarehouse[$warehouseId->value()] ?? Quantity::zero();
    }

    public function reservedAt(WarehouseId $warehouseId): Quantity
    {
        return $this->reservedByWarehouse[$warehouseId->value()] ?? Quantity::zero();
    }

    public function availableQuantityAt(WarehouseId $warehouseId): Quantity
    {
        return $this->quantityAt($warehouseId)->subtract($this->reservedAt($warehouseId));
    }

    public function id(): ProductId
    {
        return $this->id;
    }

    public function sku(): SKU
    {
        if ($this->sku === null) {
            throw new \LogicException('Product has not been initialized with a ProductCreated event.');
        }

        return $this->sku;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function barcode(): ?string
    {
        return $this->barcode;
    }

    public function category(): ?string
    {
        return $this->category;
    }

    /**
     * @return DomainEvent[]
     */
    public function releaseRecordedEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
