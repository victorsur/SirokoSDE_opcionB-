<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Persistence\DoctrineType;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Custom Doctrine DBAL type for pgvector's `vector` column type.
 * Handles serialization/deserialization between PHP float[] and pgvector format.
 */
final class VectorType extends Type
{
    public const string NAME = 'vector';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        $dimension = $column['length'] ?? 1536;

        return sprintf('vector(%d)', $dimension);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?array
    {
        if ($value === null) {
            return null;
        }

        // pgvector returns format: [0.1,0.2,...,0.n]
        $trimmed = trim((string) $value, '[]');
        if ($trimmed === '') {
            return [];
        }

        return array_map('floatval', explode(',', $trimmed));
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return '[' . implode(',', $value) . ']';
        }

        return (string) $value;
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}

