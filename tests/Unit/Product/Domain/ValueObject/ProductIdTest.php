<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Domain\ValueObject;

use App\Product\Domain\ValueObject\ProductId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProductId::class)]
final class ProductIdTest extends TestCase
{
    #[Test]
    public function test_generate_creates_valid_uuid_v4(): void
    {
        $id = ProductId::generate();

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $id->value()
        );
    }

    #[Test]
    public function test_generate_creates_unique_ids(): void
    {
        $id1 = ProductId::generate();
        $id2 = ProductId::generate();

        self::assertFalse($id1->equals($id2));
    }

    #[Test]
    public function test_fromString_accepts_valid_uuid(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $id = ProductId::fromString($uuid);

        self::assertSame($uuid, $id->value());
    }

    #[Test]
    public function test_fromString_throws_on_invalid_uuid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Invalid ProductId/');

        ProductId::fromString('not-a-uuid');
    }

    #[Test]
    public function test_fromString_throws_on_empty_string(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ProductId::fromString('');
    }

    #[Test]
    public function test_equals_returns_true_for_same_value(): void
    {
        $id1 = ProductId::fromString('550e8400-e29b-41d4-a716-446655440000');
        $id2 = ProductId::fromString('550e8400-e29b-41d4-a716-446655440000');

        self::assertTrue($id1->equals($id2));
    }

    #[Test]
    public function test_equals_is_case_insensitive(): void
    {
        $id1 = ProductId::fromString('550e8400-e29b-41d4-a716-446655440000');
        $id2 = ProductId::fromString('550E8400-E29B-41D4-A716-446655440000');

        self::assertTrue($id1->equals($id2));
    }
}

