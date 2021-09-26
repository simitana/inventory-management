<?php

declare(strict_types=1);

namespace App\Providers;

use Domain\Repositories\EventStoreInterface;
use Domain\Repositories\ProductRepositoryInterface;
use Domain\Repositories\WarehouseRepositoryInterface;
use Illuminate\Support\ServiceProvider;
use Infrastructure\Persistence\EloquentEventStore;
use Infrastructure\Persistence\EloquentProductRepository;
use Infrastructure\Persistence\EloquentWarehouseRepository;

final class DomainServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(EventStoreInterface::class, EloquentEventStore::class);
        $this->app->bind(ProductRepositoryInterface::class, EloquentProductRepository::class);
        $this->app->bind(WarehouseRepositoryInterface::class, EloquentWarehouseRepository::class);
    }
}
