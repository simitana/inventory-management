<?php

declare(strict_types=1);

namespace Domain\Exceptions;

final class InvalidQuantityException extends DomainException
{
    public static function negativeValue(int $value): self
    {
        return new self("Quantity cannot be negative, {$value} given.");
    }
}
