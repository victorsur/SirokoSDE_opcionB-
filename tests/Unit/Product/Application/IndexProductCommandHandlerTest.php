<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Application;

use App\Product\Application\Command\IndexProduct\IndexProductCommand;
use App\Product\Application\Command\IndexProduct\IndexProductCommandHandler;
use App\Product\Application\Exception\EmbeddingGenerationFailedException;
use App\Product\Application\Port\EmbeddingGenerator;
use App\Product\Domain\Product;
use App\Product\Domain\ProductRepository;
use App\Product\Domain\ValueObject\Embedding;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(IndexProductCommandHandler::class)]
final class IndexProductCommandHandlerTest extends TestCase
{
    private ProductRepository&MockObject $repository;
    private EmbeddingGenerator&MockObject $embeddingGenerator;
    private IndexProductCommandHandler $handler;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(ProductRepository::class);
        $this->embeddingGenerator = $this->createMock(EmbeddingGenerator::class);
        $this->handler = new IndexProductCommandHandler($this->repository, $this->embeddingGenerator);
    }

    private function makeEmbedding(): Embedding
    {
        return Embedding::fromArray(array_fill(0, Embedding::DIMENSION, 0.42));
    }

    #[Test]
    public function test_happy_path_saves_product_and_returns_id(): void
    {
        $command = new IndexProductCommand(
            id: null,
            name: 'Camiseta térmica roja',
            description: 'Manga larga, forro polar'
        );

        $this->embeddingGenerator
            ->expects(self::once())
            ->method('generate')
            ->with('Camiseta térmica roja Manga larga, forro polar')
            ->willReturn($this->makeEmbedding());

        $this->repository
            ->expects(self::once())
            ->method('save')
            ->with(self::isInstanceOf(Product::class));

        $returnedId = ($this->handler)($command);

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $returnedId
        );
    }

    #[Test]
    public function test_uses_provided_id_when_given(): void
    {
        $givenId = '550e8400-e29b-41d4-a716-446655440000';

        $command = new IndexProductCommand(
            id: $givenId,
            name: 'Producto',
            description: 'Descripción'
        );

        $this->embeddingGenerator->method('generate')->willReturn($this->makeEmbedding());

        $savedProduct = null;
        $this->repository
            ->expects(self::once())
            ->method('save')
            ->willReturnCallback(function (Product $p) use (&$savedProduct) {
                $savedProduct = $p;
            });

        $returnedId = ($this->handler)($command);

        self::assertSame($givenId, $returnedId);
        self::assertSame($givenId, $savedProduct?->id()->value());
    }

    #[Test]
    public function test_throws_when_embedding_generation_fails(): void
    {
        $this->expectException(EmbeddingGenerationFailedException::class);

        $command = new IndexProductCommand(id: null, name: 'Test', description: 'Desc');

        $this->embeddingGenerator
            ->method('generate')
            ->willThrowException(new EmbeddingGenerationFailedException('API timeout'));

        $this->repository->expects(self::never())->method('save');

        ($this->handler)($command);
    }

    #[Test]
    public function test_throws_on_empty_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/cannot be empty/');

        $command = new IndexProductCommand(id: null, name: '', description: 'Desc');
        $this->embeddingGenerator->expects(self::never())->method('generate');
        $this->repository->expects(self::never())->method('save');

        ($this->handler)($command);
    }

    #[Test]
    public function test_throws_on_empty_description(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/cannot be empty/');

        $command = new IndexProductCommand(id: null, name: 'Valid Name', description: '');
        $this->embeddingGenerator->expects(self::never())->method('generate');

        ($this->handler)($command);
    }

    #[Test]
    public function test_throws_on_invalid_id_format(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Invalid ProductId/');

        $command = new IndexProductCommand(id: 'not-a-uuid', name: 'Name', description: 'Desc');

        ($this->handler)($command);
    }

    #[Test]
    public function test_embedding_text_concatenates_name_and_description(): void
    {
        $command = new IndexProductCommand(
            id: null,
            name: 'Chaqueta impermeable',
            description: 'Para senderismo en montaña'
        );

        $this->embeddingGenerator
            ->expects(self::once())
            ->method('generate')
            ->with('Chaqueta impermeable Para senderismo en montaña')
            ->willReturn($this->makeEmbedding());

        $this->repository->method('save');

        ($this->handler)($command);
    }
}

