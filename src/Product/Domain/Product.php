<?php

declare(strict_types=1);

namespace App\Product\Domain;

use App\Product\Domain\Event\ProductIndexed;
use App\Product\Domain\ValueObject\Embedding;
use App\Product\Domain\ValueObject\ProductDescription;
use App\Product\Domain\ValueObject\ProductId;
use App\Product\Domain\ValueObject\ProductName;

final class Product
{
    /** @var object[] */
    private array $domainEvents = [];

    private function __construct(
        private readonly ProductId $id,
        private readonly ProductName $name,
        private readonly ProductDescription $description,
        private readonly Embedding $embedding,
        private readonly \DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * Named constructor for creating a new Product.
     * Fires ProductIndexed domain event.
     */
    public static function create(
        ProductId $id,
        ProductName $name,
        ProductDescription $description,
        Embedding $embedding,
    ): self {
        $product = new self($id, $name, $description, $embedding, new \DateTimeImmutable());
        $product->recordEvent(new ProductIndexed($id->value()));

        return $product;
    }

    /**
     * Named constructor for reconstituting from persistence.
     * Does NOT fire domain events.
     */
    public static function reconstitute(
        ProductId $id,
        ProductName $name,
        ProductDescription $description,
        Embedding $embedding,
        \DateTimeImmutable $createdAt,
    ): self {
        return new self($id, $name, $description, $embedding, $createdAt);
    }

    public function id(): ProductId
    {
        return $this->id;
    }

    public function name(): ProductName
    {
        return $this->name;
    }

    public function description(): ProductDescription
    {
        return $this->description;
    }

    public function embedding(): Embedding
    {
        return $this->embedding;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return object[]
     */
    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    private function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }
}

