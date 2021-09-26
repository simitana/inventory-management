<?php

declare(strict_types=1);

namespace Tests\Infrastructure;

use Domain\Entities\Product;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\SKU;
use Domain\ValueObjects\WarehouseId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Persistence\Eloquent\ProductInventoryRecord;
use Infrastructure\Persistence\Eloquent\StockMovementRecord;
use Infrastructure\Persistence\Eloquent\WarehouseStockLevelRecord;
use Infrastructure\Persistence\EloquentEventStore;
use Infrastructure\Persistence\EloquentProductRepository;
use Infrastructure\Persistence\EventSerializer;
use Infrastructure\Projections\ProductInventoryProjector;
use Infrastructure\Projections\StockMovementProjector;
use Tests\TestCase;

final class EloquentProductRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_product_persists_its_events_and_updates_projections(): void
    {
        $repository = $this->makeRepository();
        $warehouseId = WarehouseId::generate();
        $productId = ProductId::generate();

        $product = Product::create($productId, new SKU('SKU-001'), 'Wireless Mouse');
        $product->adjustStock($warehouseId, new Quantity(10), MovementDirection::inbound(), MovementReason::purchase());

        $repository->save($product);

        $this->assertDatabaseHas('product_inventories', [
            'product_id' => $productId->value(),
            'sku' => 'SKU-001',
            'name' => 'Wireless Mouse',
        ]);

        $this->assertDatabaseHas('warehouse_stock_levels', [
            'product_id' => $productId->value(),
            'warehouse_id' => $warehouseId->value(),
            'quantity' => 10,
        ]);

        $this->assertSame(1, StockMovementRecord::query()->count());
    }

    public function test_it_finds_a_product_by_replaying_its_event_stream(): void
    {
        $repository = $this->makeRepository();
        $warehouseId = WarehouseId::generate();
        $productId = ProductId::generate();

        $product = Product::create($productId, new SKU('SKU-001'), 'Wireless Mouse');
        $product->adjustStock($warehouseId, new Quantity(10), MovementDirection::inbound(), MovementReason::purchase());
        $repository->save($product);

        $found = $repository->find($productId);

        $this->assertNotNull($found);
        $this->assertSame('Wireless Mouse', $found->name());
        $this->assertSame(10, $found->quantityAt($warehouseId)->value());
    }

    public function test_it_returns_null_for_an_unknown_product(): void
    {
        $repository = $this->makeRepository();

        $this->assertNull($repository->find(ProductId::generate()));
    }

    public function test_it_detects_an_existing_sku(): void
    {
        $repository = $this->makeRepository();
        $product = Product::create(ProductId::generate(), new SKU('SKU-001'), 'Wireless Mouse');
        $repository->save($product);

        $this->assertTrue($repository->existsWithSku(new SKU('SKU-001')));
        $this->assertFalse($repository->existsWithSku(new SKU('SKU-002')));
    }

    public function test_saving_a_product_with_no_new_events_is_a_no_op(): void
    {
        $repository = $this->makeRepository();
        $product = Product::create(ProductId::generate(), new SKU('SKU-001'), 'Wireless Mouse');
        $repository->save($product);

        $repository->save($product);

        $this->assertSame(1, ProductInventoryRecord::query()->count());
    }

    public function test_a_transfer_updates_both_warehouse_stock_levels_and_creates_two_movements(): void
    {
        $repository = $this->makeRepository();
        $source = WarehouseId::generate();
        $destination = WarehouseId::generate();
        $productId = ProductId::generate();

        $product = Product::create($productId, new SKU('SKU-001'), 'Wireless Mouse');
        $product->adjustStock($source, new Quantity(10), MovementDirection::inbound(), MovementReason::purchase());
        $product->transferTo($source, $destination, new Quantity(4));
        $repository->save($product);

        $this->assertSame(6, (int) WarehouseStockLevelRecord::query()
            ->where('product_id', $productId->value())
            ->where('warehouse_id', $source->value())
            ->value('quantity'));

        $this->assertSame(4, (int) WarehouseStockLevelRecord::query()
            ->where('product_id', $productId->value())
            ->where('warehouse_id', $destination->value())
            ->value('quantity'));

        $this->assertSame(3, StockMovementRecord::query()->count());
    }

    private function makeRepository(): EloquentProductRepository
    {
        return new EloquentProductRepository(
            new EloquentEventStore(new EventSerializer()),
            new ProductInventoryProjector(),
            new StockMovementProjector()
        );
    }
}
