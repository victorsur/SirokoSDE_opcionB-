<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus;

interface CommandBus
{
    /**
     * Dispatches a command. May return a result (e.g. generated ID).
     * Design note: pure CQRS commands return void, but returning an auto-generated
     * aggregate ID is a common pragmatic exception to avoid an extra query.
     */
    public function dispatch(object $command): mixed;
}

