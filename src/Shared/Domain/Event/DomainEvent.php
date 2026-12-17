<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

/**
 * Something that happened in the domain. Events are stored in the outbox in the
 * same transaction as the change, then relayed to the message bus (S01-B07).
 *
 * The payload is an explicit list of scalars. It is JSON in the database, so a
 * row that someone tampered with can never instantiate arbitrary objects.
 */
interface DomainEvent
{
    /**
     * @return array<string, scalar|null>
     */
    public function toPayload(): array;

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): static;
}
