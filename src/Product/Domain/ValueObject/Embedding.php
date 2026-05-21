<?php

declare(strict_types=1);

namespace App\Product\Domain\ValueObject;

final class Embedding
{
    public const int DIMENSION = 1536;

    /** @param float[] $values */
    private function __construct(private readonly array $values)
    {
    }

    /** @param float[]|int[] $values */
    public static function fromArray(array $values): self
    {
        $floats = array_map('floatval', $values);

        if (count($floats) !== self::DIMENSION) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Embedding must have exactly %d dimensions, %d given.',
                    self::DIMENSION,
                    count($floats)
                )
            );
        }

        foreach ($floats as $index => $value) {
            if (!is_finite($value)) {
                throw new \InvalidArgumentException(
                    sprintf('Embedding value at index %d is not a finite number.', $index)
                );
            }
        }

        return new self($floats);
    }

    /** @return float[] */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * Serializes to pgvector format: [f1,f2,...,fn]
     */
    public function toPgVectorString(): string
    {
        return '[' . implode(',', $this->values) . ']';
    }

    /**
     * Parses from pgvector format: [f1,f2,...,fn]
     */
    public static function fromPgVectorString(string $pgVector): self
    {
        $trimmed = trim($pgVector, '[]');
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Cannot parse empty pgvector string.');
        }

        $values = array_map('floatval', explode(',', $trimmed));
        return self::fromArray($values);
    }
}

