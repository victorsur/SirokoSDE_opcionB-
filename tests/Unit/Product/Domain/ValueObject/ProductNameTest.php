<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Domain\ValueObject;

use App\Product\Domain\ValueObject\ProductName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProductName::class)]
final class ProductNameTest extends TestCase
{
    #[Test]
    public function test_valid_name_is_accepted(): void
    {
        $name = new ProductName('Camiseta térmica roja');
        self::assertSame('Camiseta térmica roja', $name->value());
    }

    #[Test]
    public function test_empty_name_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/cannot be empty/');

        new ProductName('');
    }

    #[Test]
    public function test_whitespace_only_name_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProductName('   ');
    }

    #[Test]
    public function test_name_exceeding_255_chars_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/255 characters/');

        new ProductName(str_repeat('a', 256));
    }

    #[Test]
    public function test_name_of_exactly_255_chars_is_accepted(): void
    {
        $name = new ProductName(str_repeat('a', 255));
        self::assertSame(255, mb_strlen($name->value()));
    }

    #[Test]
    public function test_equals_returns_true_for_same_value(): void
    {
        $name1 = new ProductName('Test Product');
        $name2 = new ProductName('Test Product');

        self::assertTrue($name1->equals($name2));
    }

    #[Test]
    public function test_equals_returns_false_for_different_values(): void
    {
        $name1 = new ProductName('Product A');
        $name2 = new ProductName('Product B');

        self::assertFalse($name1->equals($name2));
    }
}

