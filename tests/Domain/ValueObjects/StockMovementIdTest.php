<?php

declare(strict_types=1);

namespace Tests\Domain\ValueObjects;

use Domain\Exceptions\InvalidIdException;
use Domain\ValueObjects\StockMovementId;
use PHPUnit\Framework\TestCase;

final class StockMovementIdTest extends TestCase
{
    public function test_it_generates_a_valid_unique_identifier(): void
    {
        $first = StockMovementId::generate();
        $second = StockMovementId::generate();

        $this->assertFalse($first->equals($second));
    }

    public function test_it_can_be_created_from_a_valid_uuid_string(): void
    {
        $uuid = '9d1f8a3e-6b2c-4e9a-8f7d-1c2b3a4d5e6f';

        $this->assertSame($uuid, StockMovementId::fromString($uuid)->value());
    }

    public function test_it_rejects_an_invalid_uuid_string(): void
    {
        $this->expectException(InvalidIdException::class);

        StockMovementId::fromString('not-a-uuid');
    }

    public function test_equal_ids_have_equal_string_representation(): void
    {
        $uuid = '9d1f8a3e-6b2c-4e9a-8f7d-1c2b3a4d5e6f';

        $this->assertSame($uuid, (string) StockMovementId::fromString($uuid));
    }
}
