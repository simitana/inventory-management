<?php

declare(strict_types=1);

namespace Domain\Exceptions;

final class InvalidSkuException extends DomainException
{
    public static function forValue(string $value): self
    {
        return new self("The value \"{$value}\" is not a valid SKU.");
    }
}
