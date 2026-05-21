<?php

declare(strict_types=1);

namespace App\Product\Application\Command\IndexProduct;

use App\Product\Application\Port\EmbeddingGenerator;
use App\Product\Domain\Product;
use App\Product\Domain\ProductRepository;
use App\Product\Domain\ValueObject\Embedding;
use App\Product\Domain\ValueObject\ProductDescription;
use App\Product\Domain\ValueObject\ProductId;
use App\Product\Domain\ValueObject\ProductName;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class IndexProductCommandHandler
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly EmbeddingGenerator $embeddingGenerator,
    ) {
    }

    /**
     * @return string The product ID (UUID)
     */
    public function __invoke(IndexProductCommand $command): string
    {
        $productId = $command->id !== null
            ? ProductId::fromString($command->id)
            : ProductId::generate();

        $name = new ProductName($command->name);
        $description = new ProductDescription($command->description);

        // Generate embedding from name + description concatenated
        $embeddingText = $name->value() . ' ' . $description->value();
        $embedding = $this->embeddingGenerator->generate($embeddingText);

        $product = Product::create($productId, $name, $description, $embedding);

        $this->productRepository->save($product);

        return $productId->value();
    }
}

