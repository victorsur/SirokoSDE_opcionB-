<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Http\Controller;

use App\Product\Application\Command\IndexProduct\IndexProductCommand;
use App\Product\Application\Exception\EmbeddingGenerationFailedException;
use App\Shared\Application\Bus\CommandBus;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\HandlerFailedException;

#[OA\Tag(name: 'Products')]
final class IndexProductController
{
    public function __construct(private readonly CommandBus $commandBus)
    {
    }

    #[OA\Post(
        path: '/api/products',
        operationId: 'indexProduct',
        summary: 'Index a product with semantic embedding',
        description: 'Creates or updates a product and generates its semantic embedding via OpenAI.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'description'],
                properties: [
                    new OA\Property(
                        property: 'id',
                        type: 'string',
                        format: 'uuid',
                        description: 'Optional UUID v4. Auto-generated if not provided.',
                        example: '550e8400-e29b-41d4-a716-446655440000'
                    ),
                    new OA\Property(
                        property: 'name',
                        type: 'string',
                        maxLength: 255,
                        description: 'Product name',
                        example: 'Camiseta térmica roja'
                    ),
                    new OA\Property(
                        property: 'description',
                        type: 'string',
                        description: 'Product description',
                        example: 'Camiseta de manga larga con forro polar interior, ideal para temperaturas frías'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Product indexed successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid')
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Validation error',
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
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return new JsonResponse(['error' => 'Invalid JSON body.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $command = new IndexProductCommand(
                id: isset($data['id']) ? (string) $data['id'] : null,
                name: (string) ($data['name'] ?? ''),
                description: (string) ($data['description'] ?? ''),
            );

            /** @var string $productId */
            $productId = $this->commandBus->dispatch($command);

            return new JsonResponse(['id' => $productId], Response::HTTP_CREATED);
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

