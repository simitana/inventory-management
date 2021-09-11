<?php

declare(strict_types=1);

namespace Domain\Events;

interface DomainEvent
{
    public function aggregateId(): string;

    public function occurredAt(): \DateTimeImmutable;

    public function toPayload(): array;
}
