<?php

declare(strict_types=1);

namespace Tests\Infrastructure;

use Domain\Events\ProductCreated;
use Domain\Events\StockAdjusted;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\SKU;
use Domain\ValueObjects\WarehouseId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Persistence\EloquentEventStore;
use Infrastructure\Persistence\EventSerializer;
use Tests\TestCase;

final class EloquentEventStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_has_no_events_for_an_unknown_aggregate(): void
    {
        $store = new EloquentEventStore(new EventSerializer());

        $this->assertFalse($store->hasEventsFor(ProductId::generate()->value()));
        $this->assertSame([], $store->load(ProductId::generate()->value()));
    }

    public function test_it_appends_and_replays_events_in_order(): void
    {
        $store = new EloquentEventStore(new EventSerializer());
        $productId = ProductId::generate();
        $warehouseId = WarehouseId::generate();

        $store->append($productId->value(), [
            new ProductCreated($productId, new SKU('SKU-001'), 'Wireless Mouse'),
        ]);

        $store->append($productId->value(), [
            new StockAdjusted($productId, $warehouseId, new Quantity(10), MovementDirection::inbound(), MovementReason::purchase()),
            new StockAdjusted($productId, $warehouseId, new Quantity(3), MovementDirection::outbound(), MovementReason::sale()),
        ]);

        $this->assertTrue($store->hasEventsFor($productId->value()));

        $events = $store->load($productId->value());

        $this->assertCount(3, $events);
        $this->assertInstanceOf(ProductCreated::class, $events[0]);
        $this->assertInstanceOf(StockAdjusted::class, $events[1]);
        $this->assertInstanceOf(StockAdjusted::class, $events[2]);
        $this->assertSame(10, $events[1]->quantity->value());
        $this->assertSame(3, $events[2]->quantity->value());
        $this->assertTrue($events[2]->direction->equals(MovementDirection::outbound()));
    }
}
