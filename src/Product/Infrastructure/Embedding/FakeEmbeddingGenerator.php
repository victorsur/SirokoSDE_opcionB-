<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Embedding;

use App\Product\Application\Port\EmbeddingGenerator;
use App\Product\Domain\ValueObject\Embedding;

/**
 * Fake embedding generator for development/testing purposes.
 * Generates random normalized embeddings WITHOUT calling OpenAI API.
 *
 * Use this when you don't have an OpenAI API key or want to test locally.
 */
final class FakeEmbeddingGenerator implements EmbeddingGenerator
{
    public function generate(string $text): Embedding
    {
        if (trim($text) === '') {
            throw new \InvalidArgumentException('Cannot generate embedding for empty text.');
        }

        // Generate deterministic random values based on text hash
        // This ensures the same text always gets the same embedding
        $seed = crc32($text);
        mt_srand($seed);

        $values = array_map(
            static fn () => (mt_rand(-1000, 1000) / 1000.0),
            array_fill(0, Embedding::DIMENSION, 0)
        );

        // L2 normalization so the vector has unit length (like real embeddings)
        $norm = sqrt(array_sum(array_map(static fn (float $v) => $v ** 2, $values)));
        if ($norm > 0.0) {
            $values = array_map(static fn (float $v) => $v / $norm, $values);
        }

        // Reset random seed to avoid affecting other random operations
        mt_srand();

        return Embedding::fromArray($values);
    }
}

