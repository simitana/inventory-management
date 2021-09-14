<?php

declare(strict_types=1);

namespace Domain\Entities;

use Domain\ValueObjects\WarehouseId;

final class Warehouse
{
    private function __construct(
        private WarehouseId $id,
        private string $name,
        private string $code,
        private bool $active
    ) {
    }

    public static function create(WarehouseId $id, string $name, string $code): self
    {
        return new self($id, $name, $code, true);
    }

    public static function reconstitute(WarehouseId $id, string $name, string $code, bool $active): self
    {
        return new self($id, $name, $code, $active);
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function deactivate(): void
    {
        $this->active = false;
    }

    public function activate(): void
    {
        $this->active = true;
    }

    public function id(): WarehouseId
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function code(): string
    {
        return $this->code;
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
