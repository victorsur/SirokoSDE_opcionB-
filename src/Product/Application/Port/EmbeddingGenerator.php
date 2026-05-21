<?php

declare(strict_types=1);

namespace App\Product\Application\Port;

use App\Product\Domain\ValueObject\Embedding;

interface EmbeddingGenerator
{
    /**
     * Generates an embedding vector for the given text.
     *
     * @throws \App\Product\Application\Exception\EmbeddingGenerationFailedException
     */
    public function generate(string $text): Embedding;
}

