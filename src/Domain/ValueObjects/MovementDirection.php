<?php

declare(strict_types=1);

namespace Domain\ValueObjects;

final class MovementDirection
{
    private const INBOUND = 'inbound';

    private const OUTBOUND = 'outbound';

    private function __construct(private string $value)
    {
    }

    public static function inbound(): self
    {
        return new self(self::INBOUND);
    }

    public static function outbound(): self
    {
        return new self(self::OUTBOUND);
    }

    public static function fromString(string $value): self
    {
        return match ($value) {
            self::INBOUND => self::inbound(),
            self::OUTBOUND => self::outbound(),
            default => throw new \InvalidArgumentException("Invalid movement direction [{$value}]."),
        };
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
