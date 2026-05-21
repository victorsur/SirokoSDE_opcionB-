<?php

declare(strict_types=1);

namespace App\Product\Domain\Event;

final class ProductIndexed
{
    public readonly \DateTimeImmutable $occurredAt;

    public function __construct(public readonly string $productId)
    {
        $this->occurredAt = new \DateTimeImmutable();
    }
}

