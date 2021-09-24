<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Domain\Repositories\EventStoreInterface;
use Illuminate\Support\Str;
use Infrastructure\Persistence\Eloquent\StoredEvent;

final class EloquentEventStore implements EventStoreInterface
{
    public function __construct(private EventSerializer $serializer)
    {
    }

    public function append(string $aggregateId, iterable $events): void
    {
        foreach ($events as $event) {
            StoredEvent::query()->create([
                'id' => (string) Str::uuid(),
                'aggregate_id' => $aggregateId,
                'event_type' => $this->serializer->typeFor($event),
                'payload' => $this->serializer->payloadFor($event),
                'occurred_at' => $event->occurredAt(),
                'created_at' => now(),
            ]);
        }
    }

    public function load(string $aggregateId): array
    {
        return StoredEvent::query()
            ->where('aggregate_id', $aggregateId)
            ->orderBy('sequence')
            ->get()
            ->map(function (StoredEvent $stored) {
                return $this->serializer->hydrate($stored->event_type, $stored->payload, $stored->occurred_at);
            })
            ->all();
    }

    public function hasEventsFor(string $aggregateId): bool
    {
        return StoredEvent::query()->where('aggregate_id', $aggregateId)->exists();
    }
}
