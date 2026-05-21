<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the products table with pgvector support and an HNSW index.
 *
 * Index decision: HNSW (m=16, ef_construction=64) chosen over IVFFlat because:
 * - No training/VACUUM required before use
 * - Better recall-latency tradeoff for small-to-medium catalogs
 * - Works correctly from the first INSERT
 * See /ai/DECISIONS.md entry #2 for full rationale.
 */
final class Version20260521000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create products table with pgvector (HNSW index, cosine similarity)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE EXTENSION IF NOT EXISTS vector');

        $this->addSql(<<<SQL
            CREATE TABLE products (
                id          UUID         NOT NULL,
                name        VARCHAR(255) NOT NULL,
                description TEXT         NOT NULL,
                embedding   vector(1536) NOT NULL,
                created_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
                PRIMARY KEY (id)
            )
        SQL);

        // HNSW index for approximate nearest neighbor search by cosine distance
        // m=16: number of bidirectional links per node (higher = better recall, more memory)
        // ef_construction=64: size of dynamic candidate list during index build
        $this->addSql(<<<SQL
            CREATE INDEX products_embedding_hnsw_idx
                ON products
                USING hnsw (embedding vector_cosine_ops)
                WITH (m = 16, ef_construction = 64)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IF EXISTS products_embedding_hnsw_idx');
        $this->addSql('DROP TABLE IF EXISTS products');
        $this->addSql('DROP EXTENSION IF EXISTS vector');
    }
}

