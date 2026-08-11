<?php

declare(strict_types=1);

namespace Application\Events;

use Domain\Events\DomainEvent;

/**
 * Port for handing a recorded Domain event to whatever event/notification
 * mechanism the running framework provides. Handlers depend on this
 * interface only, never on a concrete dispatcher.
 */
interface DomainEventPublisherInterface
{
    public function publish(DomainEvent $event): void;
}
