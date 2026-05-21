<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Domain\ValueObject;

use App\Product\Domain\ValueObject\Embedding;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Embedding::class)]
final class EmbeddingTest extends TestCase
{
    #[Test]
    public function test_fromArray_creates_valid_embedding_with_correct_dimension(): void
    {
        $values = array_fill(0, Embedding::DIMENSION, 0.1);
        $embedding = Embedding::fromArray($values);

        self::assertCount(Embedding::DIMENSION, $embedding->values());
    }

    #[Test]
    public function test_fromArray_throws_when_dimension_is_wrong(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/1536 dimensions/');

        Embedding::fromArray(array_fill(0, 100, 0.1));
    }

    #[Test]
    public function test_fromArray_throws_when_empty(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Embedding::fromArray([]);
    }

    #[Test]
    public function test_toPgVectorString_returns_bracketed_csv(): void
    {
        $values = array_fill(0, Embedding::DIMENSION, 0.5);
        $embedding = Embedding::fromArray($values);
        $str = $embedding->toPgVectorString();

        self::assertStringStartsWith('[', $str);
        self::assertStringEndsWith(']', $str);
        self::assertStringContainsString('0.5', $str);
    }

    #[Test]
    public function test_fromPgVectorString_round_trips_correctly(): void
    {
        $original = array_fill(0, Embedding::DIMENSION, 0.12345);
        $embedding = Embedding::fromArray($original);
        $pgStr = $embedding->toPgVectorString();
        $restored = Embedding::fromPgVectorString($pgStr);

        // Float comparison with delta
        foreach ($restored->values() as $index => $value) {
            self::assertEqualsWithDelta($original[$index], $value, 0.00001);
        }
    }

    #[Test]
    public function test_fromPgVectorString_throws_on_empty(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Embedding::fromPgVectorString('[]');
    }

    #[Test]
    public function test_fromArray_converts_integers_to_floats(): void
    {
        $values = array_fill(0, Embedding::DIMENSION, 1);
        $embedding = Embedding::fromArray($values);

        self::assertSame(1.0, $embedding->values()[0]);
    }

    #[Test]
    public function test_fromArray_throws_on_non_finite_values(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/finite/');

        $values = array_fill(0, Embedding::DIMENSION, 0.1);
        $values[0] = INF;
        Embedding::fromArray($values);
    }
}

