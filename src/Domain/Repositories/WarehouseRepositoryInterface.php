<?php

declare(strict_types=1);

namespace Domain\Repositories;

use Domain\Entities\Warehouse;
use Domain\ValueObjects\WarehouseId;

interface WarehouseRepositoryInterface
{
    public function save(Warehouse $warehouse): void;

    public function find(WarehouseId $id): ?Warehouse;

    public function findByCode(string $code): ?Warehouse;

    /**
     * @return Warehouse[]
     */
    public function all(): array;
}
