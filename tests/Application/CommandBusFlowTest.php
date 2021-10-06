<?php

declare(strict_types=1);

namespace Tests\Application;

use Application\Bus\CommandBusInterface;
use Application\Commands\AdjustStockCommand;
use Application\Commands\CreateProductCommand;
use Application\Commands\ReleaseStockReservationCommand;
use Application\Commands\ReserveStockCommand;
use Application\Commands\TransferStockCommand;
use Application\Queries\GetProductInventoryHandler;
use Application\Queries\GetProductInventoryQuery;
use Application\Queries\GetStockMovementsHandler;
use Application\Queries\GetStockMovementsQuery;
use Domain\Exceptions\DuplicateSkuException;
use Domain\Exceptions\InsufficientStockException;
use Domain\ValueObjects\WarehouseId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CommandBusFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_product_makes_it_visible_through_the_inventory_query(): void
    {
        $bus = $this->app->make(CommandBusInterface::class);

        $productId = $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'));

        $view = $this->app->make(GetProductInventoryHandler::class)
            ->handle(new GetProductInventoryQuery($productId->value()));

        $this->assertNotNull($view);
        $this->assertSame('SKU-001', $view->sku);
        $this->assertSame('Wireless Mouse', $view->name);
        $this->assertSame([], $view->stockByWarehouse);
    }

    public function test_creating_a_product_with_a_duplicate_sku_is_rejected(): void
    {
        $bus = $this->app->make(CommandBusInterface::class);
        $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'));

        $this->expectException(DuplicateSkuException::class);

        $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'));
    }

    public function test_the_full_purchase_reservation_and_sale_flow_reflects_in_queries(): void
    {
        $bus = $this->app->make(CommandBusInterface::class);
        $warehouseId = WarehouseId::generate()->value();

        $productId = $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'))->value();

        $bus->dispatch(new AdjustStockCommand($productId, $warehouseId, 20, 'inbound', 'purchase'));
        $bus->dispatch(new ReserveStockCommand($productId, $warehouseId, 5, 'order-1'));
        $bus->dispatch(new ReleaseStockReservationCommand($productId, $warehouseId, 5, 'order-1'));
        $bus->dispatch(new AdjustStockCommand($productId, $warehouseId, 3, 'outbound', 'sale', 'order-1'));

        $view = $this->app->make(GetProductInventoryHandler::class)
            ->handle(new GetProductInventoryQuery($productId));

        $this->assertSame(17, $view->stockByWarehouse[$warehouseId]['quantity']);
        $this->assertSame(0, $view->stockByWarehouse[$warehouseId]['reserved']);

        $movements = $this->app->make(GetStockMovementsHandler::class)
            ->handle(new GetStockMovementsQuery($productId));

        $this->assertCount(2, $movements);
    }

    public function test_transferring_more_stock_than_available_is_rejected(): void
    {
        $bus = $this->app->make(CommandBusInterface::class);
        $source = WarehouseId::generate()->value();
        $destination = WarehouseId::generate()->value();

        $productId = $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'))->value();
        $bus->dispatch(new AdjustStockCommand($productId, $source, 2, 'inbound', 'purchase'));

        $this->expectException(InsufficientStockException::class);

        $bus->dispatch(new TransferStockCommand($productId, $source, $destination, 3));
    }
}
