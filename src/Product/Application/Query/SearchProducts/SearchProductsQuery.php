<?php

declare(strict_types=1);

namespace App\Product\Application\Query\SearchProducts;

final class SearchProductsQuery
{
    public const int DEFAULT_LIMIT = 10;
    public const int MAX_LIMIT = 50;

    public function __construct(
        public readonly string $query,
        public readonly int $limit = self::DEFAULT_LIMIT,
    ) {
        if (trim($query) === '') {
            throw new \InvalidArgumentException('Search query cannot be empty.');
        }

        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new \InvalidArgumentException(
                sprintf('Limit must be between 1 and %d, %d given.', self::MAX_LIMIT, $limit)
            );
        }
    }
}

