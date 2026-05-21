<?php

declare(strict_types=1);

namespace App\Product\Application\Query\SearchProducts;

use App\Product\Application\Port\EmbeddingGenerator;
use App\Product\Domain\Product;
use App\Product\Domain\ProductRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class SearchProductsQueryHandler
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly EmbeddingGenerator $embeddingGenerator,
    ) {
    }

    public function __invoke(SearchProductsQuery $query): SearchProductsResponse
    {
        $embedding = $this->embeddingGenerator->generate($query->query);
        $rawResults = $this->productRepository->findSimilar($embedding, $query->limit);

        $dtos = array_map(
            static fn (array $result) => new ProductDto(
                id: $result['product']->id()->value(),
                name: $result['product']->name()->value(),
                description: $result['product']->description()->value(),
                score: $result['score'],
            ),
            $rawResults
        );

        return new SearchProductsResponse(
            results: $dtos,
            query: $query->query,
            total: count($dtos),
        );
    }
}

