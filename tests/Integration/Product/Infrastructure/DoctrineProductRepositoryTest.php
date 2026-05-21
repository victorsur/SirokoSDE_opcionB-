<?php

declare(strict_types=1);

namespace App\Tests\Integration\Product\Infrastructure;

use App\Product\Domain\Product;
use App\Product\Domain\ValueObject\Embedding;
use App\Product\Domain\ValueObject\ProductDescription;
use App\Product\Domain\ValueObject\ProductId;
use App\Product\Domain\ValueObject\ProductName;
use App\Product\Infrastructure\Persistence\DoctrineProductRepository;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Integration test for DoctrineProductRepository.
 * Requires the test database to be running (postgres_test service in docker-compose.yml).
 *
 * Run with: DATABASE_URL=$DATABASE_TEST_URL php bin/phpunit --group integration
 */
final class DoctrineProductRepositoryTest extends KernelTestCase
{
    private DoctrineProductRepository $repository;
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel(['environment' => 'test']);
        $container = static::getContainer();

        /** @var Connection $connection */
        $this->connection = $container->get(Connection::class);
        $this->repository = new DoctrineProductRepository($this->connection);

        // Clean table before each test for isolation
        $this->connection->executeStatement('TRUNCATE TABLE products');
    }

    private function makeEmbedding(float $value = 0.1): Embedding
    {
        return Embedding::fromArray(array_fill(0, Embedding::DIMENSION, $value));
    }

    private function makeProduct(string $name = 'Product', float $embeddingValue = 0.1): Product
    {
        return Product::create(
            ProductId::generate(),
            new ProductName($name),
            new ProductDescription('A test product description'),
            $this->makeEmbedding($embeddingValue)
        );
    }

    /** @group integration */
    public function test_save_and_find_by_id(): void
    {
        $product = $this->makeProduct('Camiseta térmica roja');
        $this->repository->save($product);

        $found = $this->repository->findById($product->id());

        self::assertNotNull($found);
        self::assertTrue($product->id()->equals($found->id()));
        self::assertSame('Camiseta térmica roja', $found->name()->value());
    }

    /** @group integration */
    public function test_find_by_id_returns_null_for_nonexistent(): void
    {
        $found = $this->repository->findById(ProductId::generate());
        self::assertNull($found);
    }

    /** @group integration */
    public function test_save_updates_existing_product_on_conflict(): void
    {
        $id = ProductId::generate();
        $original = Product::create(
            $id,
            new ProductName('Original Name'),
            new ProductDescription('Original description'),
            $this->makeEmbedding(0.1)
        );
        $this->repository->save($original);

        $updated = Product::create(
            $id,
            new ProductName('Updated Name'),
            new ProductDescription('Updated description'),
            $this->makeEmbedding(0.2)
        );
        $this->repository->save($updated);

        $count = $this->connection->fetchOne('SELECT COUNT(*) FROM products WHERE id = :id', ['id' => $id->value()]);
        self::assertSame('1', (string) $count);

        $found = $this->repository->findById($id);
        self::assertSame('Updated Name', $found?->name()->value());
    }

    /** @group integration */
    public function test_find_similar_returns_results_ordered_by_cosine_similarity(): void
    {
        // Product 1: embedding close to query (first half 1.0, second half 0.0)
        $embedding1 = array_merge(
            array_fill(0, Embedding::DIMENSION / 2, 1.0),
            array_fill(0, Embedding::DIMENSION / 2, 0.0)
        );
        $product1 = Product::create(
            ProductId::generate(),
            new ProductName('Camiseta térmica'),
            new ProductDescription('Para el frío'),
            Embedding::fromArray($embedding1)
        );

        // Product 2: embedding far from query (first half 0.0, second half 1.0)
        $embedding2 = array_merge(
            array_fill(0, Embedding::DIMENSION / 2, 0.0),
            array_fill(0, Embedding::DIMENSION / 2, 1.0)
        );
        $product2 = Product::create(
            ProductId::generate(),
            new ProductName('Pantalón verano'),
            new ProductDescription('Tela ligera'),
            Embedding::fromArray($embedding2)
        );

        $this->repository->save($product1);
        $this->repository->save($product2);

        // Query with embedding similar to product1 (first half 1.0, second half 0.0)
        $queryEmbedding = Embedding::fromArray($embedding1);
        $results = $this->repository->findSimilar($queryEmbedding, 10);

        self::assertCount(2, $results);
        // First result should be the more similar one
        self::assertSame('Camiseta térmica', $results[0]['product']->name()->value());
        self::assertGreaterThan($results[1]['score'], $results[0]['score']);
    }

    /** @group integration */
    public function test_find_similar_respects_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->repository->save($this->makeProduct("Product $i", 0.1 * ($i + 1)));
        }

        $results = $this->repository->findSimilar($this->makeEmbedding(0.5), 3);

        self::assertCount(3, $results);
    }

    /** @group integration */
    public function test_find_similar_returns_score_between_0_and_1(): void
    {
        $product = $this->makeProduct();
        $this->repository->save($product);

        $results = $this->repository->findSimilar($this->makeEmbedding(), 1);

        self::assertCount(1, $results);
        self::assertGreaterThanOrEqual(0.0, $results[0]['score']);
        self::assertLessThanOrEqual(1.0, $results[0]['score']);
    }
}

