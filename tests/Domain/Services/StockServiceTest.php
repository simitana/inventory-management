<?php

declare(strict_types=1);

namespace Tests\Domain\Services;

use Domain\Entities\Product;
use Domain\Events\LowStockAlertRaised;
use Domain\Exceptions\DuplicateSkuException;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\Services\StockService;
use Domain\ValueObjects\MovementDirection;
use Domain\ValueObjects\MovementReason;
use Domain\ValueObjects\ProductId;
use Domain\ValueObjects\Quantity;
use Domain\ValueObjects\SKU;
use Domain\ValueObjects\WarehouseId;
use PHPUnit\Framework\TestCase;

final class StockServiceTest extends TestCase
{
    public function test_it_allows_a_sku_that_does_not_exist_yet(): void
    {
        $service = new StockService($this->repositoryKnowingSkus([]));

        $service->ensureSkuIsUnique(new SKU('SKU-001'));

        $this->addToAssertionCount(1);
    }

    public function test_it_rejects_a_sku_already_in_use(): void
    {
        $service = new StockService($this->repositoryKnowingSkus(['SKU-001']));

        $this->expectException(DuplicateSkuException::class);

        $service->ensureSkuIsUnique(new SKU('SKU-001'));
    }

    public function test_it_raises_no_alert_when_stock_is_above_threshold(): void
    {
        $warehouseId = WarehouseId::generate();
        $product = $this->createProductWithStock($warehouseId, 20);
        $service = new StockService($this->repositoryKnowingSkus([]));

        $alert = $service->evaluateLowStock($product, $warehouseId, new Quantity(5));

        $this->assertNull($alert);
    }

    public function test_it_raises_an_alert_when_stock_reaches_the_threshold(): void
    {
        $warehouseId = WarehouseId::generate();
        $product = $this->createProductWithStock($warehouseId, 5);
        $service = new StockService($this->repositoryKnowingSkus([]));

        $alert = $service->evaluateLowStock($product, $warehouseId, new Quantity(5));

        $this->assertInstanceOf(LowStockAlertRaised::class, $alert);
        $this->assertSame(5, $alert->currentQuantity->value());
    }

    private function createProductWithStock(WarehouseId $warehouseId, int $quantity): Product
    {
        $product = Product::create(ProductId::generate(), new SKU('SKU-001'), 'Wireless Mouse');
        $product->adjustStock($warehouseId, new Quantity($quantity), MovementDirection::inbound(), MovementReason::purchase());
        $product->releaseRecordedEvents();

        return $product;
    }

    /**
     * @param  string[]  $existingSkus
     */
    private function repositoryKnowingSkus(array $existingSkus): ProductRepositoryInterface
    {
        return new class($existingSkus) implements ProductRepositoryInterface
        {
            /** @var string[] */
            private array $existingSkus;

            public function __construct(array $existingSkus)
            {
                $this->existingSkus = $existingSkus;
            }

            public function save(Product $product): void
            {
            }

            public function find(ProductId $id): ?Product
            {
                return null;
            }

            public function existsWithSku(SKU $sku): bool
            {
                return in_array($sku->value(), $this->existingSkus, true);
            }
        };
    }
}
