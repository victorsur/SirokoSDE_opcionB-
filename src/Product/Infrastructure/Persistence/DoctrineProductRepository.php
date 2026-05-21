<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Persistence;

use App\Product\Domain\Product;
use App\Product\Domain\ProductRepository;
use App\Product\Domain\ValueObject\Embedding;
use App\Product\Domain\ValueObject\ProductDescription;
use App\Product\Domain\ValueObject\ProductId;
use App\Product\Domain\ValueObject\ProductName;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/**
 * PostgreSQL + pgvector implementation of ProductRepository using DBAL.
 * The domain entity is completely decoupled from Doctrine — manual hydration is used.
 */
final class DoctrineProductRepository implements ProductRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function save(Product $product): void
    {
        $sql = <<<SQL
            INSERT INTO products (id, name, description, embedding, created_at)
            VALUES (:id, :name, :description, CAST(:embedding AS vector), :created_at)
            ON CONFLICT (id) DO UPDATE SET
                name        = EXCLUDED.name,
                description = EXCLUDED.description,
                embedding   = EXCLUDED.embedding
        SQL;

        $this->connection->executeStatement($sql, [
            'id'          => $product->id()->value(),
            'name'        => $product->name()->value(),
            'description' => $product->description()->value(),
            'embedding'   => $product->embedding()->toPgVectorString(),
            'created_at'  => $product->createdAt()->format('Y-m-d H:i:sP'),
        ]);
    }

    public function findById(ProductId $id): ?Product
    {
        $sql = 'SELECT id, name, description, embedding::text, created_at FROM products WHERE id = :id';
        $row = $this->connection->fetchAssociative($sql, ['id' => $id->value()]);

        if ($row === false) {
            return null;
        }

        return $this->hydrate($row);
    }

    /**
     * @return array{product: Product, score: float}[]
     */
    public function findSimilar(Embedding $embedding, int $limit = 10): array
    {
        // Uses HNSW index via <=> cosine distance operator (see PLAN.md §9)
        $sql = <<<SQL
            SELECT
                id,
                name,
                description,
                embedding::text,
                created_at,
                1 - (embedding <=> CAST(:queryVector AS vector)) AS similarity
            FROM products
            ORDER BY embedding <=> CAST(:queryVector AS vector)
            LIMIT :limit
        SQL;

        $result = $this->connection->executeQuery(
            $sql,
            [
                'queryVector' => $embedding->toPgVectorString(),
                'limit'       => $limit,
            ],
            [
                'queryVector' => ParameterType::STRING,
                'limit'       => ParameterType::INTEGER,
            ]
        );

        $products = [];
        foreach ($result->iterateAssociative() as $row) {
            $products[] = [
                'product' => $this->hydrate($row),
                'score'   => (float) $row['similarity'],
            ];
        }

        return $products;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Product
    {
        return Product::reconstitute(
            id: ProductId::fromString((string) $row['id']),
            name: new ProductName((string) $row['name']),
            description: new ProductDescription((string) $row['description']),
            embedding: Embedding::fromPgVectorString((string) $row['embedding']),
            createdAt: new \DateTimeImmutable((string) $row['created_at']),
        );
    }
}

