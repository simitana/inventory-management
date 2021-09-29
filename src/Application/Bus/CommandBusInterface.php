<?php

declare(strict_types=1);

namespace Application\Bus;

interface CommandBusInterface
{
    /**
     * @return mixed
     */
    public function dispatch(object $command);
}
