<?php

declare(strict_types=1);

namespace Tests\Domain\Entities;

use Domain\Entities\Warehouse;
use Domain\ValueObjects\WarehouseId;
use PHPUnit\Framework\TestCase;

final class WarehouseTest extends TestCase
{
    public function test_a_new_warehouse_is_active_by_default(): void
    {
        $warehouse = Warehouse::create(WarehouseId::generate(), 'Main Warehouse', 'WH-01');

        $this->assertTrue($warehouse->isActive());
    }

    public function test_it_can_be_deactivated_and_reactivated(): void
    {
        $warehouse = Warehouse::create(WarehouseId::generate(), 'Main Warehouse', 'WH-01');

        $warehouse->deactivate();
        $this->assertFalse($warehouse->isActive());

        $warehouse->activate();
        $this->assertTrue($warehouse->isActive());
    }

    public function test_it_can_be_renamed(): void
    {
        $warehouse = Warehouse::create(WarehouseId::generate(), 'Main Warehouse', 'WH-01');

        $warehouse->rename('Central Warehouse');

        $this->assertSame('Central Warehouse', $warehouse->name());
    }

    public function test_it_can_be_reconstituted_with_a_known_state(): void
    {
        $id = WarehouseId::generate();

        $warehouse = Warehouse::reconstitute($id, 'Main Warehouse', 'WH-01', false);

        $this->assertTrue($warehouse->id()->equals($id));
        $this->assertFalse($warehouse->isActive());
    }
}
