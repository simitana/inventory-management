<?php

declare(strict_types=1);

namespace Domain\Repositories;

use Domain\Events\DomainEvent;

interface EventStoreInterface
{
    /**
     * @param  iterable<DomainEvent>  $events
     */
    public function append(string $aggregateId, iterable $events): void;

    /**
     * @return DomainEvent[]
     */
    public function load(string $aggregateId): array;

    public function hasEventsFor(string $aggregateId): bool;
}
