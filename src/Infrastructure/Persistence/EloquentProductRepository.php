<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Domain\Entities\Product;
use Domain\Repositories\EventStoreInterface;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\SKU;
use Illuminate\Support\Facades\DB;
use Infrastructure\Persistence\Eloquent\ProductInventoryRecord;
use Infrastructure\Projections\ProductInventoryProjector;
use Infrastructure\Projections\StockMovementProjector;

final class EloquentProductRepository implements ProductRepositoryInterface
{
    public function __construct(
        private EventStoreInterface $eventStore,
        private ProductInventoryProjector $inventoryProjector,
        private StockMovementProjector $movementProjector
    ) {
    }

    public function save(Product $product): void
    {
        $events = $product->releaseRecordedEvents();

        if (empty($events)) {
            return;
        }

        DB::transaction(function () use ($product, $events) {
            $this->eventStore->append($product->id()->value(), $events);

            foreach ($events as $event) {
                $this->inventoryProjector->project($event);
                $this->movementProjector->project($event);
            }
        });
    }

    public function find(ProductId $id): ?Product
    {
        if (! $this->eventStore->hasEventsFor($id->value())) {
            return null;
        }

        return Product::reconstituteFromEvents($id, $this->eventStore->load($id->value()));
    }

    public function existsWithSku(SKU $sku): bool
    {
        return ProductInventoryRecord::query()->where('sku', $sku->value())->exists();
    }
}
