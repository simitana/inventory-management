<?php

declare(strict_types=1);

namespace App\Providers;

use Application\Bus\CommandBusInterface;
use Application\Queries\ProductInventoryReaderInterface;
use Application\Queries\StockMovementReaderInterface;
use Illuminate\Support\ServiceProvider;
use Infrastructure\Bus\LaravelCommandBus;
use Infrastructure\Queries\EloquentProductInventoryReader;
use Infrastructure\Queries\EloquentStockMovementReader;

final class ApplicationServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(CommandBusInterface::class, LaravelCommandBus::class);
        $this->app->bind(ProductInventoryReaderInterface::class, EloquentProductInventoryReader::class);
        $this->app->bind(StockMovementReaderInterface::class, EloquentStockMovementReader::class);
    }
}
