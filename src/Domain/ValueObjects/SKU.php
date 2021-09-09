<?php

declare(strict_types=1);

namespace Domain\ValueObjects;

use Domain\Exceptions\InvalidSkuException;

final class SKU
{
    private const PATTERN = '/^[A-Z0-9]+(-[A-Z0-9]+)*$/';

    private const MIN_LENGTH = 3;

    private const MAX_LENGTH = 32;

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtoupper(trim($value));

        if (! $this->isValid($normalized)) {
            throw InvalidSkuException::forValue($value);
        }

        $this->value = $normalized;
    }

    private function isValid(string $value): bool
    {
        $length = strlen($value);

        return $length >= self::MIN_LENGTH
            && $length <= self::MAX_LENGTH
            && preg_match(self::PATTERN, $value) === 1;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
