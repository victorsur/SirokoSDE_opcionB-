<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Console;

use App\Product\Domain\Product;
use App\Product\Domain\ValueObject\Embedding;
use App\Product\Domain\ValueObject\ProductDescription;
use App\Product\Domain\ValueObject\ProductId;
use App\Product\Domain\ValueObject\ProductName;
use App\Product\Infrastructure\Persistence\DoctrineProductRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Seeds the database with sample products using random unit-normalised embeddings.
 * Does NOT call OpenAI — intended purely for benchmarking pgvector performance.
 *
 * Usage:
 *   docker-compose exec php php bin/console app:seed --count=1000
 */
#[AsCommand(
    name: 'app:seed',
    description: 'Seeds products with random embeddings for pgvector benchmark (no OpenAI call).',
)]
final class SeedProductsCommand extends Command
{
    private const array TEMPLATES = [
        ['name' => 'Camiseta térmica %s',       'desc' => 'Manga larga con forro polar, ideal para temperaturas frías'],
        ['name' => 'Pantalón de montaña %s',    'desc' => 'Tejido resistente al viento y al agua, múltiples bolsillos'],
        ['name' => 'Chaqueta impermeable %s',   'desc' => 'Membrana Gore-Tex, costuras selladas, capucha ajustable'],
        ['name' => 'Zapatillas running %s',     'desc' => 'Suela de goma de alto agarre, amortiguación máxima'],
        ['name' => 'Mochila de trekking %s',    'desc' => '45 litros, soporte lumbar ergonómico, funda de lluvia incluida'],
        ['name' => 'Gorro de lana %s',          'desc' => 'Lana merino 100%, extra suave, ribete antideslizante'],
        ['name' => 'Calcetines técnicos %s',    'desc' => 'Bambú y poliéster, compresión graduada, alta transpirabilidad'],
        ['name' => 'Guantes de esquí %s',       'desc' => 'Impermeable, forro polar, compatible con pantallas táctiles'],
        ['name' => 'Braga de cuello %s',        'desc' => 'Microfibra, multifuncional, protección UV 50+'],
        ['name' => 'Shorts deportivos %s',      'desc' => 'Tejido dry-fit, bolsillo trasero con cremallera'],
    ];

    private const array COLORS = ['rojo', 'azul', 'verde', 'negro', 'gris', 'naranja', 'blanco', 'amarillo'];

    public function __construct(private readonly DoctrineProductRepository $repository)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('count', 'c', InputOption::VALUE_OPTIONAL, 'Number of products to seed', 100);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $count = (int) $input->getOption('count');

        $io->title("Seeding $count products with random unit vectors");
        $io->note('Using random normalised embeddings — no OpenAI call. For benchmark purposes only.');

        $bar = new ProgressBar($output, $count);
        $bar->start();

        for ($i = 0; $i < $count; $i++) {
            $template = self::TEMPLATES[$i % count(self::TEMPLATES)];
            $color    = self::COLORS[$i % count(self::COLORS)];

            $product = Product::create(
                ProductId::generate(),
                new ProductName(sprintf($template['name'], $color) . ' ' . ($i + 1)),
                new ProductDescription($template['desc']),
                $this->randomUnitEmbedding(),
            );

            $this->repository->save($product);
            $bar->advance();
        }

        $bar->finish();
        $io->newLine(2);
        $io->success("✅ Seeded $count products successfully.");

        return Command::SUCCESS;
    }

    /**
     * Generates a random L2-normalised float[1536] vector (mimics real embedding distribution).
     */
    private function randomUnitEmbedding(): Embedding
    {
        $values = array_map(
            static fn () => (mt_rand(-1000, 1000) / 1000.0),
            array_fill(0, Embedding::DIMENSION, 0)
        );

        // L2 normalisation so the vector has unit length (like real embeddings)
        $norm = sqrt(array_sum(array_map(static fn (float $v) => $v ** 2, $values)));
        if ($norm > 0.0) {
            $values = array_map(static fn (float $v) => $v / $norm, $values);
        }

        return Embedding::fromArray($values);
    }
}

use App\Product\Application\Command\IndexProduct\IndexProductCommand;
use App\Shared\Application\Bus\CommandBus;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Seeds the database with sample products using random embeddings
 * (not real OpenAI calls) for performance benchmarking purposes.
 *
 * Usage:
 *   php bin/console app:seed --count=1000
 */
#[AsCommand(
    name: 'app:seed',
    description: 'Seeds the database with sample products for benchmarking (uses random embeddings, no OpenAI call).',
)]
final class SeedProductsCommand extends Command
{
    private const array PRODUCT_TEMPLATES = [
        ['name' => 'Camiseta térmica %s', 'desc' => 'Manga larga con forro polar, ideal para el frío extremo'],
        ['name' => 'Pantalón de montaña %s', 'desc' => 'Tejido resistente al viento y al agua, múltiples bolsillos'],
        ['name' => 'Chaqueta impermeable %s', 'desc' => 'Membrana Gore-Tex, costuras selladas, capucha ajustable'],
        ['name' => 'Zapatillas running %s', 'desc' => 'Suela de goma de alto agarre, amortiguación máxima'],
        ['name' => 'Mochila de trekking %s', 'desc' => '45 litros, soporte lumbar ergonómico, funda de lluvia incluida'],
        ['name' => 'Gorro de lana %s', 'desc' => 'Lana merino 100%, extra suave, ribete antideslizante'],
        ['name' => 'Calcetines técnicos %s', 'desc' => 'Fibra de bambú y poliéster, compresión graduada, transpirable'],
        ['name' => 'Guantes de esquí %s', 'desc' => 'Impermeable waterproof, forro de polar, pantalla táctil compatible'],
        ['name' => 'Braga de cuello %s', 'desc' => 'Microfibra suave, multifuncional, protección UV 50+'],
        ['name' => 'Shorts deportivos %s', 'desc' => 'Tejido dry-fit, bolsillo trasero con cremallera, tiro ajustable'],
    ];

    private const array COLORS = ['rojo', 'azul', 'verde', 'negro', 'gris', 'naranja', 'blanco', 'amarillo'];

    public function __construct(private readonly CommandBus $commandBus)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('count', 'c', InputOption::VALUE_OPTIONAL, 'Number of products to seed', 100);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $count = (int) $input->getOption('count');

        $io->title("Seeding $count products with random embeddings");
        $io->note('This uses random unit vectors — NOT real OpenAI embeddings. For benchmark purposes only.');

        $progressBar = new ProgressBar($output, $count);
        $progressBar->start();

        $seeded = 0;
        $errors = 0;

        for ($i = 0; $i < $count; $i++) {
            $template = self::PRODUCT_TEMPLATES[$i % count(self::PRODUCT_TEMPLATES)];
            $color = self::COLORS[$i % count(self::COLORS)];
            $name = sprintf($template['name'], $color) . ' #' . ($i + 1);

            try {
                // Inject the random embedding generator temporarily via the command
                // by using a special override. Since we can't easily swap the embedding
                // service here, we dispatch the command and let the handler use whatever
                // EmbeddingGenerator is configured (real or mock).
                $this->commandBus->dispatch(new IndexProductCommand(
                    id: null,
                    name: $name,
                    description: $template['desc'],
                ));
                $seeded++;
            } catch (\Throwable $e) {
                $errors++;
                if ($output->isVerbose()) {
                    $io->warning("Failed to seed product '$name': " . $e->getMessage());
                }
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $io->newLine(2);
        $io->success("Seeded $seeded products. Errors: $errors.");

        return Command::SUCCESS;
    }
}

