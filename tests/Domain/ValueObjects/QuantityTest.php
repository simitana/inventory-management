<?php

declare(strict_types=1);

namespace Tests\Domain\ValueObjects;

use Domain\Exceptions\InvalidQuantityException;
use Domain\ValueObjects\Quantity;
use PHPUnit\Framework\TestCase;

final class QuantityTest extends TestCase
{
    public function test_it_rejects_negative_values(): void
    {
        $this->expectException(InvalidQuantityException::class);

        new Quantity(-1);
    }

    public function test_it_adds_quantities(): void
    {
        $result = (new Quantity(10))->add(new Quantity(5));

        $this->assertSame(15, $result->value());
    }

    public function test_it_subtracts_quantities(): void
    {
        $result = (new Quantity(10))->subtract(new Quantity(4));

        $this->assertSame(6, $result->value());
    }

    public function test_subtracting_below_zero_throws(): void
    {
        $this->expectException(InvalidQuantityException::class);

        (new Quantity(3))->subtract(new Quantity(4));
    }

    public function test_zero_is_zero(): void
    {
        $this->assertTrue(Quantity::zero()->isZero());
        $this->assertFalse((new Quantity(1))->isZero());
    }

    public function test_comparison(): void
    {
        $this->assertTrue((new Quantity(5))->isGreaterThanOrEqualTo(new Quantity(5)));
        $this->assertTrue((new Quantity(6))->isGreaterThanOrEqualTo(new Quantity(5)));
        $this->assertFalse((new Quantity(4))->isGreaterThanOrEqualTo(new Quantity(5)));
    }
}
