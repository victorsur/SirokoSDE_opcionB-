<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Embedding;

use App\Product\Application\Exception\EmbeddingGenerationFailedException;
use App\Product\Application\Port\EmbeddingGenerator;
use App\Product\Domain\ValueObject\Embedding;
use OpenAI;

/**
 * OpenAI adapter for generating text embeddings using text-embedding-3-small.
 * API Key is injected from environment variable (never hardcoded).
 */
final class OpenAIEmbeddingGenerator implements EmbeddingGenerator
{
    private readonly \OpenAI\Client $client;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'text-embedding-3-small',
    ) {
        $this->client = OpenAI::client($this->apiKey);
    }

    public function generate(string $text): Embedding
    {
        if (trim($text) === '') {
            throw new \InvalidArgumentException('Cannot generate embedding for empty text.');
        }

        try {
            $response = $this->client->embeddings()->create([
                'model' => $this->model,
                'input' => $text,
            ]);

            $values = $response->embeddings[0]->embedding;

            return Embedding::fromArray($values);
        } catch (\Throwable $e) {
            throw new EmbeddingGenerationFailedException($e->getMessage(), $e);
        }
    }
}

