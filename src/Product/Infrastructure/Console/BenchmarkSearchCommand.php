<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Console;

use App\Product\Domain\ValueObject\Embedding;
use App\Product\Infrastructure\Persistence\DoctrineProductRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Measures pgvector HNSW search latency with random query embeddings.
 *
 * Outputs p50, p95 and p99 latency in milliseconds and the total number
 * of products in the table at the time of the benchmark.
 *
 * Usage:
 *   docker-compose exec php php bin/console app:benchmark:search --queries=100 --limit=10
 *
 * Recommended workflow:
 *   1. php bin/console app:seed --count=10000
 *   2. php bin/console app:benchmark:search --queries=200
 */
#[AsCommand(
    name: 'app:benchmark:search',
    description: 'Benchmarks pgvector HNSW similarity search latency.',
)]
final class BenchmarkSearchCommand extends Command
{
    public function __construct(private readonly DoctrineProductRepository $repository)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('queries', null, InputOption::VALUE_OPTIONAL, 'Number of benchmark queries to run', 100)
            ->addOption('limit',   null, InputOption::VALUE_OPTIONAL, 'Result limit per query',              10);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io      = new SymfonyStyle($input, $output);
        $queries = (int) $input->getOption('queries');
        $limit   = (int) $input->getOption('limit');

        $io->title('pgvector HNSW Benchmark — Semantic Search Latency');

        // Warm up: one cold query before measuring
        $this->repository->findSimilar($this->randomEmbedding(), $limit);

        $latencies = [];

        $io->text("Running $queries queries (limit=$limit)…");

        for ($i = 0; $i < $queries; $i++) {
            $start = hrtime(true);
            $this->repository->findSimilar($this->randomEmbedding(), $limit);
            $elapsed = (hrtime(true) - $start) / 1_000_000; // ns → ms
            $latencies[] = $elapsed;
        }

        sort($latencies);

        $p50  = $this->percentile($latencies, 50);
        $p95  = $this->percentile($latencies, 95);
        $p99  = $this->percentile($latencies, 99);
        $mean = array_sum($latencies) / count($latencies);
        $min  = $latencies[0];
        $max  = $latencies[count($latencies) - 1];

        $io->newLine();
        $io->section('Results');
        $io->definitionList(
            ['Queries run'  => $queries],
            ['Result limit' => $limit],
            ['Min latency'  => number_format($min, 2) . ' ms'],
            ['Mean latency' => number_format($mean, 2) . ' ms'],
            ['p50 latency'  => number_format($p50, 2) . ' ms'],
            ['p95 latency'  => number_format($p95, 2) . ' ms'],
            ['p99 latency'  => number_format($p99, 2) . ' ms'],
            ['Max latency'  => number_format($max, 2) . ' ms'],
        );

        $io->note([
            'Index type: HNSW (m=16, ef_construction=64)',
            'Similarity: cosine (<=> operator)',
            'Embedding:  1536 dimensions (text-embedding-3-small)',
        ]);

        $io->success('Benchmark complete. Add results to ai/PLAN.md or README.md.');

        return Command::SUCCESS;
    }

    /** @param float[] $sorted */
    private function percentile(array $sorted, int $p): float
    {
        $index = (int) ceil(count($sorted) * $p / 100) - 1;
        return $sorted[max(0, $index)];
    }

    private function randomEmbedding(): Embedding
    {
        $values = array_map(
            static fn () => (mt_rand(-1000, 1000) / 1000.0),
            array_fill(0, Embedding::DIMENSION, 0)
        );

        $norm = sqrt(array_sum(array_map(static fn (float $v) => $v ** 2, $values)));
        if ($norm > 0.0) {
            $values = array_map(static fn (float $v) => $v / $norm, $values);
        }

        return Embedding::fromArray($values);
    }
}

