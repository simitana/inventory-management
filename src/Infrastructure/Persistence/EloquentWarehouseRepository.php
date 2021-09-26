<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Domain\Entities\Warehouse;
use Domain\Repositories\WarehouseRepositoryInterface;
use Domain\ValueObjects\WarehouseId;
use Infrastructure\Persistence\Eloquent\WarehouseRecord;

final class EloquentWarehouseRepository implements WarehouseRepositoryInterface
{
    public function save(Warehouse $warehouse): void
    {
        WarehouseRecord::query()->updateOrCreate(
            ['id' => $warehouse->id()->value()],
            [
                'name' => $warehouse->name(),
                'code' => $warehouse->code(),
                'active' => $warehouse->isActive(),
            ]
        );
    }

    public function find(WarehouseId $id): ?Warehouse
    {
        $record = WarehouseRecord::query()->find($id->value());

        return $record ? $this->toDomain($record) : null;
    }

    public function findByCode(string $code): ?Warehouse
    {
        $record = WarehouseRecord::query()->where('code', $code)->first();

        return $record ? $this->toDomain($record) : null;
    }

    public function all(): array
    {
        return WarehouseRecord::query()
            ->get()
            ->map(function (WarehouseRecord $record) {
                return $this->toDomain($record);
            })
            ->all();
    }

    private function toDomain(WarehouseRecord $record): Warehouse
    {
        return Warehouse::reconstitute(
            WarehouseId::fromString($record->id),
            $record->name,
            $record->code,
            $record->active
        );
    }
}
