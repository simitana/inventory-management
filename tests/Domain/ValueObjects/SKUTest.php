<?php

declare(strict_types=1);

namespace Tests\Domain\ValueObjects;

use Domain\Exceptions\InvalidSkuException;
use Domain\ValueObjects\SKU;
use PHPUnit\Framework\TestCase;

final class SKUTest extends TestCase
{
    /**
     * @dataProvider validSkuProvider
     */
    public function test_it_accepts_valid_skus(string $input, string $expected): void
    {
        $this->assertSame($expected, (new SKU($input))->value());
    }

    public function validSkuProvider(): iterable
    {
        yield ['ABC-123', 'ABC-123'];
        yield ['abc123', 'ABC123'];
        yield ['  SKU-001  ', 'SKU-001'];
        yield ['A1B2C3', 'A1B2C3'];
    }

    /**
     * @dataProvider invalidSkuProvider
     */
    public function test_it_rejects_invalid_skus(string $input): void
    {
        $this->expectException(InvalidSkuException::class);

        new SKU($input);
    }

    public function invalidSkuProvider(): iterable
    {
        yield 'too short' => ['AB'];
        yield 'trailing dash' => ['ABC-'];
        yield 'leading dash' => ['-ABC'];
        yield 'double dash' => ['AB--CD'];
        yield 'invalid characters' => ['AB_CD'];
        yield 'empty' => [''];
    }

    public function test_two_skus_with_same_value_are_equal(): void
    {
        $this->assertTrue((new SKU('SKU-001'))->equals(new SKU('sku-001')));
    }
}
