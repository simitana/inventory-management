<?php

declare(strict_types=1);

namespace Tests\Domain\Entities;

use Domain\Entities\Product;
use Domain\Events\ProductCreated;
use Domain\Events\StockAdjusted;
use Domain\Events\StockReservationReleased;
use Domain\Events\StockReserved;
use Domain\Exceptions\InsufficientStockException;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\SKU;
use Domain\ValueObjects\WarehouseId;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    public function test_creating_a_product_records_a_product_created_event(): void
    {
        $productId = ProductId::generate();

        $product = Product::create($productId, new SKU('SKU-001'), 'Wireless Mouse');

        $events = $product->releaseRecordedEvents();

        $this->assertCount(1, $events);
        $this->assertInstanceOf(ProductCreated::class, $events[0]);
        $this->assertSame('Wireless Mouse', $product->name());
        $this->assertTrue($product->sku()->equals(new SKU('SKU-001')));
    }

    public function test_releasing_recorded_events_clears_the_internal_buffer(): void
    {
        $product = Product::create(ProductId::generate(), new SKU('SKU-001'), 'Wireless Mouse');

        $product->releaseRecordedEvents();

        $this->assertSame([], $product->releaseRecordedEvents());
    }

    public function test_inbound_adjustment_increases_stock(): void
    {
        $warehouseId = WarehouseId::generate();
        $product = $this->createProductWithStock($warehouseId, 10);

        $this->assertSame(10, $product->quantityAt($warehouseId)->value());
    }

    public function test_outbound_adjustment_decreases_stock(): void
    {
        $warehouseId = WarehouseId::generate();
        $product = $this->createProductWithStock($warehouseId, 10);

        $product->adjustStock($warehouseId, new Quantity(4), MovementDirection::outbound(), MovementReason::sale());

        $this->assertSame(6, $product->quantityAt($warehouseId)->value());
    }

    public function test_outbound_adjustment_beyond_available_stock_throws(): void
    {
        $warehouseId = WarehouseId::generate();
        $product = $this->createProductWithStock($warehouseId, 5);

        $this->expectException(InsufficientStockException::class);

        $product->adjustStock($warehouseId, new Quantity(6), MovementDirection::outbound(), MovementReason::sale());
    }

    public function test_reserving_stock_reduces_available_quantity_without_touching_physical_stock(): void
    {
        $warehouseId = WarehouseId::generate();
        $product = $this->createProductWithStock($warehouseId, 10);

        $product->reserve($warehouseId, new Quantity(4), 'order-1');

        $this->assertSame(10, $product->quantityAt($warehouseId)->value());
        $this->assertSame(6, $product->availableQuantityAt($warehouseId)->value());
    }

    public function test_reserving_more_than_available_throws(): void
    {
        $warehouseId = WarehouseId::generate();
        $product = $this->createProductWithStock($warehouseId, 5);
        $product->reserve($warehouseId, new Quantity(5), 'order-1');

        $this->expectException(InsufficientStockException::class);

        $product->reserve($warehouseId, new Quantity(1), 'order-2');
    }

    public function test_releasing_a_reservation_restores_available_quantity(): void
    {
        $warehouseId = WarehouseId::generate();
        $product = $this->createProductWithStock($warehouseId, 10);
        $product->reserve($warehouseId, new Quantity(4), 'order-1');

        $product->releaseReservation($warehouseId, new Quantity(4), 'order-1');

        $this->assertSame(10, $product->availableQuantityAt($warehouseId)->value());
    }

    public function test_transferring_stock_moves_quantity_between_warehouses(): void
    {
        $source = WarehouseId::generate();
        $destination = WarehouseId::generate();
        $product = $this->createProductWithStock($source, 10);

        $product->transferTo($source, $destination, new Quantity(3));

        $this->assertSame(7, $product->quantityAt($source)->value());
        $this->assertSame(3, $product->quantityAt($destination)->value());
    }

    public function test_transferring_more_than_available_throws(): void
    {
        $source = WarehouseId::generate();
        $destination = WarehouseId::generate();
        $product = $this->createProductWithStock($source, 2);

        $this->expectException(InsufficientStockException::class);

        $product->transferTo($source, $destination, new Quantity(3));
    }

    public function test_it_can_be_reconstituted_from_a_stream_of_events(): void
    {
        $productId = ProductId::generate();
        $warehouseId = WarehouseId::generate();

        $events = [
            new ProductCreated($productId, new SKU('SKU-001'), 'Wireless Mouse'),
            new StockAdjusted($productId, $warehouseId, new Quantity(20), MovementDirection::inbound(), MovementReason::purchase()),
            new StockAdjusted($productId, $warehouseId, new Quantity(5), MovementDirection::outbound(), MovementReason::sale()),
            new StockReserved($productId, $warehouseId, new Quantity(3), 'order-1'),
            new StockReservationReleased($productId, $warehouseId, new Quantity(3), 'order-1'),
        ];

        $product = Product::reconstituteFromEvents($productId, $events);

        $this->assertSame('Wireless Mouse', $product->name());
        $this->assertSame(15, $product->quantityAt($warehouseId)->value());
        $this->assertSame(15, $product->availableQuantityAt($warehouseId)->value());
        $this->assertSame([], $product->releaseRecordedEvents());
    }

    private function createProductWithStock(WarehouseId $warehouseId, int $quantity): Product
    {
        $product = Product::create(ProductId::generate(), new SKU('SKU-001'), 'Wireless Mouse');
        $product->adjustStock($warehouseId, new Quantity($quantity), MovementDirection::inbound(), MovementReason::purchase());
        $product->releaseRecordedEvents();

        return $product;
    }
}
