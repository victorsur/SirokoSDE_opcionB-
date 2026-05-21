<?php

declare(strict_types=1);

namespace App\Product\Application\Query\SearchProducts;

final class SearchProductsResponse
{
    /** @param ProductDto[] $results */
    public function __construct(
        public readonly array $results,
        public readonly string $query,
        public readonly int $total,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'results' => array_map(
                static fn (ProductDto $dto) => [
                    'id'          => $dto->id,
                    'name'        => $dto->name,
                    'description' => $dto->description,
                    'score'       => round($dto->score, 4),
                ],
                $this->results
            ),
            'query' => $this->query,
            'total' => $this->total,
        ];
    }
}

