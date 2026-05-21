<?php

declare(strict_types=1);

namespace App\Product\Application\Command\IndexProduct;

final class IndexProductCommand
{
    public function __construct(
        public readonly ?string $id,
        public readonly string $name,
        public readonly string $description,
    ) {
    }
}

