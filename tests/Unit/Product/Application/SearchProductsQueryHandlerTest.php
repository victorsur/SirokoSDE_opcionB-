<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Application;

use App\Product\Application\Exception\EmbeddingGenerationFailedException;
use App\Product\Application\Port\EmbeddingGenerator;
use App\Product\Application\Query\SearchProducts\SearchProductsQuery;
use App\Product\Application\Query\SearchProducts\SearchProductsQueryHandler;
use App\Product\Application\Query\SearchProducts\SearchProductsResponse;
use App\Product\Domain\Product;
use App\Product\Domain\ProductRepository;
use App\Product\Domain\ValueObject\Embedding;
use App\Product\Domain\ValueObject\ProductDescription;
use App\Product\Domain\ValueObject\ProductId;
use App\Product\Domain\ValueObject\ProductName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(SearchProductsQueryHandler::class)]
final class SearchProductsQueryHandlerTest extends TestCase
{
    private ProductRepository&MockObject $repository;
    private EmbeddingGenerator&MockObject $embeddingGenerator;
    private SearchProductsQueryHandler $handler;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(ProductRepository::class);
        $this->embeddingGenerator = $this->createMock(EmbeddingGenerator::class);
        $this->handler = new SearchProductsQueryHandler($this->repository, $this->embeddingGenerator);
    }

    private function makeEmbedding(): Embedding
    {
        return Embedding::fromArray(array_fill(0, Embedding::DIMENSION, 0.1));
    }

    private function makeProduct(string $name = 'Camiseta térmica roja'): Product
    {
        return Product::reconstitute(
            ProductId::generate(),
            new ProductName($name),
            new ProductDescription('Descripción del producto'),
            $this->makeEmbedding(),
            new \DateTimeImmutable()
        );
    }

    #[Test]
    public function test_happy_path_returns_ordered_results(): void
    {
        $embedding = $this->makeEmbedding();

        $this->embeddingGenerator
            ->expects(self::once())
            ->method('generate')
            ->with('camiseta roja para el frío')
            ->willReturn($embedding);

        $resultRows = [
            ['product' => $this->makeProduct('Camiseta térmica roja'), 'score' => 0.95],
            ['product' => $this->makeProduct('Jersey de lana rojo'),    'score' => 0.82],
        ];

        $this->repository
            ->expects(self::once())
            ->method('findSimilar')
            ->with($embedding, 10)
            ->willReturn($resultRows);

        $query = new SearchProductsQuery(query: 'camiseta roja para el frío');
        $response = ($this->handler)($query);

        self::assertInstanceOf(SearchProductsResponse::class, $response);
        self::assertCount(2, $response->results);
        self::assertSame(2, $response->total);
        self::assertSame('camiseta roja para el frío', $response->query);
        self::assertSame(0.95, $response->results[0]->score);
        self::assertSame('Camiseta térmica roja', $response->results[0]->name);
    }

    #[Test]
    public function test_empty_results_returns_empty_response(): void
    {
        $this->embeddingGenerator->method('generate')->willReturn($this->makeEmbedding());
        $this->repository->method('findSimilar')->willReturn([]);

        $response = ($this->handler)(new SearchProductsQuery(query: 'producto inexistente'));

        self::assertCount(0, $response->results);
        self::assertSame(0, $response->total);
    }

    #[Test]
    public function test_custom_limit_is_passed_to_repository(): void
    {
        $this->embeddingGenerator->method('generate')->willReturn($this->makeEmbedding());

        $this->repository
            ->expects(self::once())
            ->method('findSimilar')
            ->with(self::anything(), 5)
            ->willReturn([]);

        ($this->handler)(new SearchProductsQuery(query: 'test', limit: 5));
    }

    #[Test]
    public function test_throws_when_embedding_fails(): void
    {
        $this->expectException(EmbeddingGenerationFailedException::class);

        $this->embeddingGenerator
            ->method('generate')
            ->willThrowException(new EmbeddingGenerationFailedException('Network error'));

        $this->repository->expects(self::never())->method('findSimilar');

        ($this->handler)(new SearchProductsQuery(query: 'camiseta'));
    }

    #[Test]
    public function test_query_empty_string_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/cannot be empty/');

        new SearchProductsQuery(query: '');
    }

    #[Test]
    public function test_limit_above_max_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Limit must be between/');

        new SearchProductsQuery(query: 'test', limit: 51);
    }

    #[Test]
    public function test_limit_zero_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SearchProductsQuery(query: 'test', limit: 0);
    }

    #[Test]
    public function test_response_to_array_rounds_score(): void
    {
        $this->embeddingGenerator->method('generate')->willReturn($this->makeEmbedding());
        $this->repository->method('findSimilar')->willReturn([
            ['product' => $this->makeProduct(), 'score' => 0.987654321],
        ]);

        $response = ($this->handler)(new SearchProductsQuery(query: 'test'));
        $array = $response->toArray();

        self::assertSame(0.9877, $array['results'][0]['score']);
    }
}

