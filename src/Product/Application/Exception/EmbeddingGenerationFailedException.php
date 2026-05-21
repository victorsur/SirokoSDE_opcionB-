<?php

declare(strict_types=1);

namespace App\Product\Application\Exception;

final class EmbeddingGenerationFailedException extends \RuntimeException
{
    public function __construct(string $reason, ?\Throwable $previous = null)
    {
        parent::__construct(
            sprintf('Embedding generation failed: %s', $reason),
            0,
            $previous
        );
    }
}

