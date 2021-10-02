<?php

declare(strict_types=1);

namespace Infrastructure\Queries;

use Application\Queries\ProductInventoryReaderInterface;
use Application\Queries\ProductInventoryView;
use Infrastructure\Persistence\Eloquent\ProductInventoryRecord;
use Infrastructure\Persistence\Eloquent\WarehouseStockLevelRecord;

final class EloquentProductInventoryReader implements ProductInventoryReaderInterface
{
    public function find(string $productId): ?ProductInventoryView
    {
        $product = ProductInventoryRecord::query()->find($productId);

        if ($product === null) {
            return null;
        }

        $stockByWarehouse = [];

        foreach (WarehouseStockLevelRecord::query()->where('product_id', $productId)->get() as $level) {
            $quantity = (int) $level->quantity;
            $reserved = (int) $level->reserved;

            $stockByWarehouse[$level->warehouse_id] = [
                'quantity' => $quantity,
                'reserved' => $reserved,
                'available' => $quantity - $reserved,
            ];
        }

        return new ProductInventoryView(
            $product->product_id,
            $product->sku,
            $product->name,
            $product->barcode,
            $product->category,
            $stockByWarehouse
        );
    }
}
