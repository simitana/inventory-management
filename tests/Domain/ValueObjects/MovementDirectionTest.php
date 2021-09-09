<?php

declare(strict_types=1);

namespace Tests\Domain\ValueObjects;

use Domain\ValueObjects\MovementDirection;
use PHPUnit\Framework\TestCase;

final class MovementDirectionTest extends TestCase
{
    public function test_inbound_and_outbound_are_not_equal(): void
    {
        $this->assertFalse(MovementDirection::inbound()->equals(MovementDirection::outbound()));
    }

    public function test_same_direction_is_equal(): void
    {
        $this->assertTrue(MovementDirection::inbound()->equals(MovementDirection::inbound()));
    }

    public function test_it_can_be_created_from_a_known_string(): void
    {
        $this->assertTrue(MovementDirection::fromString('inbound')->equals(MovementDirection::inbound()));
        $this->assertTrue(MovementDirection::fromString('outbound')->equals(MovementDirection::outbound()));
    }

    public function test_it_rejects_an_unknown_string(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MovementDirection::fromString('sideways');
    }
}
