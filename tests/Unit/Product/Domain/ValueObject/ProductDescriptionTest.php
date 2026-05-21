<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Domain\ValueObject;

use App\Product\Domain\ValueObject\ProductDescription;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProductDescription::class)]
final class ProductDescriptionTest extends TestCase
{
    #[Test]
    public function test_valid_description_is_accepted(): void
    {
        $description = new ProductDescription('Camiseta de manga larga con forro polar interior');
        self::assertSame('Camiseta de manga larga con forro polar interior', $description->value());
    }

    #[Test]
    public function test_empty_description_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/cannot be empty/');

        new ProductDescription('');
    }

    #[Test]
    public function test_whitespace_only_description_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProductDescription('   ');
    }

    #[Test]
    public function test_very_long_description_is_accepted(): void
    {
        $longText = str_repeat('a', 5000);
        $description = new ProductDescription($longText);
        self::assertSame($longText, $description->value());
    }

    #[Test]
    public function test_equals_returns_true_for_same_value(): void
    {
        $d1 = new ProductDescription('Same description');
        $d2 = new ProductDescription('Same description');
        self::assertTrue($d1->equals($d2));
    }

    #[Test]
    public function test_equals_returns_false_for_different_values(): void
    {
        $d1 = new ProductDescription('Description A');
        $d2 = new ProductDescription('Description B');
        self::assertFalse($d1->equals($d2));
    }
}

