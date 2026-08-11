<?php

declare(strict_types=1);

namespace Domain\Exceptions;

final class InvalidIdException extends DomainException
{
    public static function forValue(string $value, string $idType): self
    {
        return new self("The value \"{$value}\" is not a valid {$idType}.");
    }
}
