<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Http\Controller;

use App\Product\Application\Exception\EmbeddingGenerationFailedException;
use App\Product\Application\Query\SearchProducts\SearchProductsQuery;
use App\Product\Application\Query\SearchProducts\SearchProductsResponse;
use App\Shared\Application\Bus\QueryBus;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\HandlerFailedException;

#[OA\Tag(name: 'Search')]
final class SearchProductsController
{
    public function __construct(private readonly QueryBus $queryBus)
    {
    }

    #[OA\Get(
        path: '/api/search',
        operationId: 'searchProducts',
        summary: 'Search products by semantic similarity',
        description: 'Searches products using semantic embeddings. Returns results ordered by cosine similarity.',
        parameters: [
            new OA\Parameter(
                name: 'q',
                in: 'query',
                required: true,
                description: 'Natural language search query',
                schema: new OA\Schema(type: 'string', example: 'camiseta roja para el frío')
            ),
            new OA\Parameter(
                name: 'limit',
                in: 'query',
                required: false,
                description: 'Maximum number of results (1–50)',
                schema: new OA\Schema(type: 'integer', default: 10, minimum: 1, maximum: 50)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Search results ordered by relevance',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'results',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                                    new OA\Property(property: 'name', type: 'string'),
                                    new OA\Property(property: 'description', type: 'string'),
                                    new OA\Property(property: 'score', type: 'number', format: 'float', description: 'Cosine similarity [0, 1]'),
                                ]
                            )
                        ),
                        new OA\Property(property: 'query', type: 'string'),
                        new OA\Property(property: 'total', type: 'integer'),
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid query parameters',
                content: new OA\JsonContent(
                    properties: [new OA\Property(property: 'error', type: 'string')]
                )
            ),
            new OA\Response(
                response: 502,
                description: 'Embedding generation failed (OpenAI error)',
                content: new OA\JsonContent(
                    properties: [new OA\Property(property: 'error', type: 'string')]
                )
            ),
        ]
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $q = (string) $request->query->get('q', '');
        $limit = (int) $request->query->get('limit', SearchProductsQuery::DEFAULT_LIMIT);

        try {
            $query = new SearchProductsQuery(query: $q, limit: $limit);

            /** @var SearchProductsResponse $response */
            $response = $this->queryBus->ask($query);

            return new JsonResponse($response->toArray(), Response::HTTP_OK);
        } catch (HandlerFailedException $e) {
            $inner = $e->getPrevious() ?? $e;
            return $this->handleException($inner);
        } catch (\Throwable $e) {
            return $this->handleException($e);
        }
    }

    private function handleException(\Throwable $e): JsonResponse
    {
        if ($e instanceof EmbeddingGenerationFailedException) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_GATEWAY);
        }

        if ($e instanceof \InvalidArgumentException) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(['error' => 'Internal server error.'], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

