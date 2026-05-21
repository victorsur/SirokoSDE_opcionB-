<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Domain;

use App\Product\Domain\Event\ProductIndexed;
use App\Product\Domain\Product;
use App\Product\Domain\ValueObject\Embedding;
use App\Product\Domain\ValueObject\ProductDescription;
use App\Product\Domain\ValueObject\ProductId;
use App\Product\Domain\ValueObject\ProductName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Product::class)]
final class ProductTest extends TestCase
{
    private function makeEmbedding(): Embedding
    {
        return Embedding::fromArray(array_fill(0, Embedding::DIMENSION, 0.1));
    }

    #[Test]
    public function test_create_builds_product_with_correct_values(): void
    {
        $id = ProductId::generate();
        $name = new ProductName('Zapatillas running azules');
        $description = new ProductDescription('Zapatillas ligeras para correr en asfalto');
        $embedding = $this->makeEmbedding();

        $product = Product::create($id, $name, $description, $embedding);

        self::assertTrue($id->equals($product->id()));
        self::assertTrue($name->equals($product->name()));
        self::assertTrue($description->equals($product->description()));
    }

    #[Test]
    public function test_create_fires_product_indexed_event(): void
    {
        $id = ProductId::generate();
        $product = Product::create(
            $id,
            new ProductName('Test'),
            new ProductDescription('Description'),
            $this->makeEmbedding()
        );

        $events = $product->pullDomainEvents();

        self::assertCount(1, $events);
        self::assertInstanceOf(ProductIndexed::class, $events[0]);
        self::assertSame($id->value(), $events[0]->productId);
    }

    #[Test]
    public function test_pull_domain_events_clears_events(): void
    {
        $product = Product::create(
            ProductId::generate(),
            new ProductName('Test'),
            new ProductDescription('Description'),
            $this->makeEmbedding()
        );

        $product->pullDomainEvents();
        $eventsAfterPull = $product->pullDomainEvents();

        self::assertEmpty($eventsAfterPull);
    }

    #[Test]
    public function test_reconstitute_does_not_fire_events(): void
    {
        $product = Product::reconstitute(
            ProductId::generate(),
            new ProductName('Test'),
            new ProductDescription('Description'),
            $this->makeEmbedding(),
            new \DateTimeImmutable()
        );

        self::assertEmpty($product->pullDomainEvents());
    }

    #[Test]
    public function test_reconstitute_preserves_created_at(): void
    {
        $createdAt = new \DateTimeImmutable('2024-01-15 10:00:00');
        $product = Product::reconstitute(
            ProductId::generate(),
            new ProductName('Test'),
            new ProductDescription('Description'),
            $this->makeEmbedding(),
            $createdAt
        );

        self::assertSame($createdAt->getTimestamp(), $product->createdAt()->getTimestamp());
    }
}

