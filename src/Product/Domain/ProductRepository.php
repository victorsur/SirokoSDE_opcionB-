<?php

declare(strict_types=1);

namespace App\Product\Domain;

use App\Product\Domain\ValueObject\Embedding;
use App\Product\Domain\ValueObject\ProductId;

interface ProductRepository
{
    public function save(Product $product): void;

    public function findById(ProductId $id): ?Product;

    /**
     * Find products by cosine similarity to the given embedding.
     *
     * @param int $limit Number of results (1–50)
     * @return array{product: Product, score: float}[]
     */
    public function findSimilar(Embedding $embedding, int $limit = 10): array;
}

