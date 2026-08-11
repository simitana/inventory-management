<?php

declare(strict_types=1);

namespace Tests\Application;

use Application\Bus\CommandBusInterface;
use Application\Commands\AdjustStockCommand;
use Application\Commands\CreateProductCommand;
use Application\Commands\ReserveStockCommand;
use Application\Commands\TransferStockCommand;
use Domain\Events\LowStockAlertRaised;
use Domain\ValueObjects\WarehouseId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class LowStockAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('inventory.low_stock_threshold', 5);
    }

    public function test_adjusting_stock_at_or_below_the_threshold_raises_a_low_stock_alert(): void
    {
        Event::fake([LowStockAlertRaised::class]);

        $bus = $this->app->make(CommandBusInterface::class);
        $warehouseId = WarehouseId::generate()->value();
        $productId = $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'))->value();

        $bus->dispatch(new AdjustStockCommand($productId, $warehouseId, 5, 'inbound', 'purchase'));

        Event::assertDispatched(LowStockAlertRaised::class, function (LowStockAlertRaised $event) use ($productId, $warehouseId) {
            return $event->productId->value() === $productId
                && $event->warehouseId->value() === $warehouseId
                && $event->currentQuantity->value() === 5
                && $event->threshold->value() === 5;
        });
    }

    public function test_adjusting_stock_above_the_threshold_raises_no_alert(): void
    {
        Event::fake([LowStockAlertRaised::class]);

        $bus = $this->app->make(CommandBusInterface::class);
        $warehouseId = WarehouseId::generate()->value();
        $productId = $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'))->value();

        $bus->dispatch(new AdjustStockCommand($productId, $warehouseId, 50, 'inbound', 'purchase'));

        Event::assertNotDispatched(LowStockAlertRaised::class);
    }

    public function test_reserving_stock_down_to_the_threshold_raises_an_alert(): void
    {
        Event::fake([LowStockAlertRaised::class]);

        $bus = $this->app->make(CommandBusInterface::class);
        $warehouseId = WarehouseId::generate()->value();
        $productId = $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'))->value();
        $bus->dispatch(new AdjustStockCommand($productId, $warehouseId, 10, 'inbound', 'purchase'));

        $bus->dispatch(new ReserveStockCommand($productId, $warehouseId, 5, 'order-1'));

        Event::assertDispatched(LowStockAlertRaised::class);
    }

    public function test_transferring_stock_out_of_a_warehouse_raises_an_alert_only_for_the_source(): void
    {
        Event::fake([LowStockAlertRaised::class]);

        $bus = $this->app->make(CommandBusInterface::class);
        $source = WarehouseId::generate();
        $destination = WarehouseId::generate();
        $productId = $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'))->value();
        $bus->dispatch(new AdjustStockCommand($productId, $source->value(), 10, 'inbound', 'purchase'));

        $bus->dispatch(new TransferStockCommand($productId, $source->value(), $destination->value(), 5));

        Event::assertDispatched(LowStockAlertRaised::class, function (LowStockAlertRaised $event) use ($source) {
            return $event->warehouseId->equals($source);
        });
        Event::assertDispatched(LowStockAlertRaised::class, 1);
    }
}
