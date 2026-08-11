<?php

declare(strict_types=1);

namespace Infrastructure\Events;

use Application\Events\DomainEventPublisherInterface;
use Domain\Events\DomainEvent;
use Illuminate\Contracts\Events\Dispatcher;

final class LaravelDomainEventPublisher implements DomainEventPublisherInterface
{
    public function __construct(private Dispatcher $dispatcher)
    {
    }

    public function publish(DomainEvent $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
