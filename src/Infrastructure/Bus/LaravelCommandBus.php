<?php

declare(strict_types=1);

namespace Infrastructure\Bus;

use Application\Bus\CommandBusInterface;
use Illuminate\Contracts\Container\Container;

final class LaravelCommandBus implements CommandBusInterface
{
    public function __construct(private Container $container)
    {
    }

    /**
     * @return mixed
     */
    public function dispatch(object $command)
    {
        $handlerClass = $this->resolveHandlerClass($command);

        $handler = $this->container->make($handlerClass);

        return $handler->handle($command);
    }

    private function resolveHandlerClass(object $command): string
    {
        $commandClass = get_class($command);
        $handlerClass = str_replace('\\Commands\\', '\\Handlers\\', $commandClass);
        $handlerClass = preg_replace('/Command$/', 'Handler', $handlerClass);

        if (! class_exists($handlerClass)) {
            throw new \RuntimeException(
                "No handler found for command [{$commandClass}]. Expected [{$handlerClass}]."
            );
        }

        return $handlerClass;
    }
}
