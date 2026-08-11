<?php

declare(strict_types=1);

namespace Domain\ValueObjects;

use Domain\Exceptions\InvalidIdException;
use Ramsey\Uuid\Uuid;

abstract class AbstractUuidId
{
    final private function __construct(private string $value)
    {
    }

    public static function generate(): static
    {
        return new static(Uuid::uuid4()->toString());
    }

    public static function fromString(string $value): static
    {
        if (! Uuid::isValid($value)) {
            throw InvalidIdException::forValue($value, static::class);
        }

        return new static($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return static::class === get_class($other) && $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
