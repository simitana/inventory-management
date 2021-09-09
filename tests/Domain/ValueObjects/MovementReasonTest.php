<?php

declare(strict_types=1);

namespace Tests\Domain\ValueObjects;

use Domain\ValueObjects\MovementReason;
use PHPUnit\Framework\TestCase;

final class MovementReasonTest extends TestCase
{
    /**
     * @dataProvider reasonProvider
     */
    public function test_it_round_trips_through_a_string(string $value, MovementReason $reason): void
    {
        $this->assertSame($value, $reason->value());
        $this->assertTrue(MovementReason::fromString($value)->equals($reason));
    }

    public function reasonProvider(): iterable
    {
        yield ['purchase', MovementReason::purchase()];
        yield ['sale', MovementReason::sale()];
        yield ['adjustment', MovementReason::adjustment()];
        yield ['transfer', MovementReason::transfer()];
        yield ['reservation', MovementReason::reservation()];
        yield ['reservation_release', MovementReason::reservationRelease()];
    }

    public function test_it_rejects_an_unknown_string(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MovementReason::fromString('unknown');
    }
}
