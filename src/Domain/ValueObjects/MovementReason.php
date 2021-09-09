<?php

declare(strict_types=1);

namespace Domain\ValueObjects;

final class MovementReason
{
    private const PURCHASE = 'purchase';

    private const SALE = 'sale';

    private const ADJUSTMENT = 'adjustment';

    private const TRANSFER = 'transfer';

    private const RESERVATION = 'reservation';

    private const RESERVATION_RELEASE = 'reservation_release';

    private function __construct(private string $value)
    {
    }

    public static function purchase(): self
    {
        return new self(self::PURCHASE);
    }

    public static function sale(): self
    {
        return new self(self::SALE);
    }

    public static function adjustment(): self
    {
        return new self(self::ADJUSTMENT);
    }

    public static function transfer(): self
    {
        return new self(self::TRANSFER);
    }

    public static function reservation(): self
    {
        return new self(self::RESERVATION);
    }

    public static function reservationRelease(): self
    {
        return new self(self::RESERVATION_RELEASE);
    }

    public static function fromString(string $value): self
    {
        return match ($value) {
            self::PURCHASE => self::purchase(),
            self::SALE => self::sale(),
            self::ADJUSTMENT => self::adjustment(),
            self::TRANSFER => self::transfer(),
            self::RESERVATION => self::reservation(),
            self::RESERVATION_RELEASE => self::reservationRelease(),
            default => throw new \InvalidArgumentException("Invalid movement reason [{$value}]."),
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
