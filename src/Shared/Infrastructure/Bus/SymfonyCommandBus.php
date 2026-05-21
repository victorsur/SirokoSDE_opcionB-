<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use App\Shared\Application\Bus\CommandBus;
use Symfony\Component\Messenger\MessageBusInterface;

final class SymfonyCommandBus implements CommandBus
{
    public function __construct(private readonly MessageBusInterface $commandBus)
    {
    }

    public function dispatch(object $command): mixed
    {
        $envelope = $this->commandBus->dispatch($command);
        /** @var \Symfony\Component\Messenger\Stamp\HandledStamp|null $stamp */
        $stamp = $envelope->last(\Symfony\Component\Messenger\Stamp\HandledStamp::class);

        return $stamp?->getResult();
    }
}

