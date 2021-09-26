<?php

declare(strict_types=1);

namespace Tests\Infrastructure;

use Domain\Entities\Warehouse;
use Domain\ValueObjects\WarehouseId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Persistence\EloquentWarehouseRepository;
use Tests\TestCase;

final class EloquentWarehouseRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_saves_and_finds_a_warehouse_by_id(): void
    {
        $repository = new EloquentWarehouseRepository();
        $warehouseId = WarehouseId::generate();
        $warehouse = Warehouse::create($warehouseId, 'Main Warehouse', 'WH-01');

        $repository->save($warehouse);
        $found = $repository->find($warehouseId);

        $this->assertNotNull($found);
        $this->assertSame('Main Warehouse', $found->name());
        $this->assertSame('WH-01', $found->code());
        $this->assertTrue($found->isActive());
    }

    public function test_it_finds_a_warehouse_by_code(): void
    {
        $repository = new EloquentWarehouseRepository();
        $repository->save(Warehouse::create(WarehouseId::generate(), 'Main Warehouse', 'WH-01'));

        $found = $repository->findByCode('WH-01');

        $this->assertNotNull($found);
        $this->assertSame('Main Warehouse', $found->name());
    }

    public function test_it_returns_null_for_an_unknown_warehouse(): void
    {
        $repository = new EloquentWarehouseRepository();

        $this->assertNull($repository->find(WarehouseId::generate()));
        $this->assertNull($repository->findByCode('UNKNOWN'));
    }

    public function test_saving_an_existing_warehouse_updates_it_in_place(): void
    {
        $repository = new EloquentWarehouseRepository();
        $warehouseId = WarehouseId::generate();
        $warehouse = Warehouse::create($warehouseId, 'Main Warehouse', 'WH-01');
        $repository->save($warehouse);

        $warehouse->deactivate();
        $warehouse->rename('Central Warehouse');
        $repository->save($warehouse);

        $found = $repository->find($warehouseId);

        $this->assertSame('Central Warehouse', $found->name());
        $this->assertFalse($found->isActive());
        $this->assertCount(1, $repository->all());
    }
}
