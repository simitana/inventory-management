# Inventory Management System

Inventory management built on hexagonal architecture, event sourcing and CQRS on top of Laravel 8. Every stock movement is an immutable domain event; current stock levels are a read-model projected from that event stream, never the source of truth themselves.

## Why event sourcing here

A spreadsheet-driven inventory answers "how much stock do we have?" but not "why?". Storing every `StockAdjusted`, `StockReserved` or `StockTransferred` as an append-only event gives a full audit trail for free, and lets the current state be rebuilt at any time by replaying the log.

## Architecture

```
src/
├── Domain/                framework-agnostic business rules
│   ├── Entities/            Product (event-sourced aggregate), Warehouse, StockMovement
│   ├── ValueObjects/        ProductId, WarehouseId, SKU, Quantity, MovementReason, MovementDirection
│   ├── Events/               ProductCreated, StockAdjusted, StockReserved, StockReservationReleased,
│   │                        StockTransferred, LowStockAlertRaised
│   ├── Repositories/         ProductRepositoryInterface, WarehouseRepositoryInterface, EventStoreInterface
│   ├── Services/             StockService (SKU uniqueness, low-stock policy)
│   └── Exceptions/           DomainException and its subtypes
│
├── Application/            use cases orchestrating the Domain
│   ├── Commands/             CreateProduct, AdjustStock, ReserveStock, ReleaseStockReservation, TransferStock
│   ├── Handlers/             one handler per command: load aggregate, call it, save it
│   ├── Queries/               GetProductInventory, GetStockMovements + reader interfaces + view DTOs
│   └── Bus/                  CommandBusInterface
│
└── Infrastructure/         adapters implementing the Domain/Application ports
    ├── Persistence/
    │   ├── Eloquent/          StoredEvent, WarehouseRecord, ProductInventoryRecord,
    │   │                    WarehouseStockLevelRecord, StockMovementRecord
    │   ├── EventSerializer.php
    │   ├── EloquentEventStore.php
    │   ├── EloquentProductRepository.php
    │   └── EloquentWarehouseRepository.php
    ├── Projections/           ProductInventoryProjector, StockMovementProjector
    ├── Queries/               EloquentProductInventoryReader, EloquentStockMovementReader
    └── Bus/                   LaravelCommandBus
```

`app/` stays Laravel's own territory (service providers, routing, HTTP kernel). `src/` is the hexagon: `Domain` has zero framework dependencies, `Infrastructure` is the only layer allowed to know about Eloquent. `Application` depends on `Domain` and on its own port interfaces only — never directly on an Eloquent model — so `EloquentProductInventoryReader`/`EloquentStockMovementReader` exist specifically to keep that dependency pointed inward on the read side too.

### The Product aggregate

`Product` is the event-sourced aggregate root. Its public methods (`adjustStock`, `reserve`, `releaseReservation`, `transferTo`) validate business invariants — no negative stock, no over-reserving — and record a domain event instead of mutating state directly. That same event is then applied to update the in-memory projection the aggregate keeps of itself. `reconstituteFromEvents()` rebuilds a `Product` from nothing but its event stream, which is exactly what `EloquentProductRepository::find()` does.

```php
$product = Product::create($id, new SKU('SKU-001'), 'Wireless Mouse');
$product->adjustStock($warehouseId, new Quantity(50), MovementDirection::inbound(), MovementReason::purchase());
$product->reserve($warehouseId, new Quantity(5), referenceId: 'order-123');

$repository->save($product); // persists events, updates read-model projections
```

### Commands and the bus

A controller (or a test) never touches a handler directly — it dispatches a command through `CommandBusInterface`:

```php
$productId = $bus->dispatch(new CreateProductCommand('SKU-001', 'Wireless Mouse'));

$bus->dispatch(new AdjustStockCommand($productId->value(), $warehouseId, 20, 'inbound', 'purchase'));
```

`LaravelCommandBus` resolves the handler by naming convention (`Application\Commands\FooCommand` → `Application\Handlers\FooHandler`) through the container. Each handler's job is strictly orchestration: load the aggregate via `ProductRepositoryInterface`, call the one domain method that expresses the intent, save it back. It never contains a business rule itself.

### CQRS

Writes go through the `Product` aggregate and land in the `events` table. Reads never touch that table directly — `EloquentProductRepository::save()` persists the new events and updates three purpose-built read tables in the same transaction:

- `product_inventories` — product master data, used for SKU-uniqueness checks and listings.
- `warehouse_stock_levels` — current quantity/reserved per product and warehouse.
- `stock_movements` — a denormalized, queryable ledger for reporting (one row per physical movement; a transfer produces two).

`GetProductInventoryHandler` and `GetStockMovementsHandler` read that side back out through reader interfaces, never through the write-side repositories.

This phase keeps write and projection in the same transaction for simplicity and consistency. Moving projection to queued listeners is the natural next step and would not require any change to the Domain layer — only a new `Infrastructure\Listeners` adapter dispatched from the handler.

### Low-stock alerts

Any command that can lower a product's *available* quantity in a warehouse — `AdjustStockCommand` (outbound), `ReserveStockCommand`, `TransferStockCommand` (source side only) — asks `Domain\Services\StockService::evaluateLowStock()` after saving whether the new level is at or below `config('inventory.low_stock_threshold')`. If it is, the handler publishes the resulting `LowStockAlertRaised` domain event through `Application\Events\DomainEventPublisherInterface`, implemented by `Infrastructure\Events\LaravelDomainEventPublisher` as a thin adapter over Laravel's event dispatcher.

That keeps the Domain and Application layers framework-agnostic: they know only the port, never that Laravel is listening. `App\Listeners\SendLowStockAlertNotification` (`ShouldQueue`) picks the event up on the Laravel side and sends `App\Notifications\LowStockAlertNotification` to `config('inventory.low_stock_alert_recipient')` — set `LOW_STOCK_THRESHOLD` and `LOW_STOCK_ALERT_RECIPIENT` in `.env` to tune it; leaving the recipient empty raises the domain event (and keeps the audit trail) without sending mail.

## Tech stack

- **PHP 8.0**, run through a Podman container built from `php:8.0-cli` (pdo_sqlite, pdo_mysql, bcmath, mbstring) plus the Composer binary — the host only has PHP 8.5 installed, and Laravel 8 targets `^7.3|^8.0`.
- **Laravel 8** (`laravel/framework` resolves to the `8.x` branch head, pinned to an exact commit in `composer.lock`: every tagged `8.83.x` release is flagged by Composer's built-in security-advisory check, and Laravel 8 is EOL so no new tag will ever supersede it).
- SQLite for local development and tests, MySQL-ready in production via `DB_CONNECTION`.
- PHPUnit 9.

## Running the tests

Every command below goes through the same container image so it runs against the real target PHP version, not the host's:

```bash
podman build -t inventory-php80 -f Dockerfile.php80 .   # see below
podman run --rm -v "$PWD:/app" -w /app inventory-php80 composer install
podman run --rm -v "$PWD:/app" -w /app inventory-php80 php artisan key:generate
podman run --rm -v "$PWD:/app" -w /app inventory-php80 touch database/database.sqlite
podman run --rm -v "$PWD:/app" -w /app inventory-php80 php artisan migrate --force
podman run --rm -v "$PWD:/app" -w /app inventory-php80 ./vendor/bin/phpunit
```

```dockerfile
# Dockerfile.php80
FROM php:8.0-cli
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libsqlite3-dev libzip-dev libonig-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql bcmath mbstring \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
```

Domain and Application tests are plain PHPUnit against in-memory objects (Domain) or the container-bound interfaces (Application), proving the business logic has no framework dependency where it matters:

```bash
./vendor/bin/phpunit --testsuite=Domain
./vendor/bin/phpunit --testsuite=Application
./vendor/bin/phpunit --testsuite=Infrastructure
```

## Status

**Implemented:** Domain (aggregate, value objects, events, domain services), Application (commands, handlers, command bus, queries, reader ports, domain event publisher port) and Infrastructure (event store, Eloquent repositories, CQRS projections, query readers, Laravel domain event publisher) — plus a queued low-stock alert notification wired end to end.

**Roadmap:**
- HTTP/Livewire UI and an API surface with Sanctum, calling into the existing command bus and query handlers.
- Move projection from the same-transaction write path to queued listeners.
- Octane, Horizon and Telescope for performance and observability.
