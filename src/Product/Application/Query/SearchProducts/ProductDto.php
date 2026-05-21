<?php

declare(strict_types=1);

namespace App\Product\Application\Query\SearchProducts;

final class ProductDto
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $description,
        public readonly float $score,
    ) {
    }
}

