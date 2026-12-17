<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Outbox;

use Symfony\Component\Messenger\Stamp\StampInterface;

/**
 * The outbox row ID travels with the event, so a consumer can detect a
 * duplicate delivery if it ever needs to.
 */
final readonly class OutboxMessageIdStamp implements StampInterface
{
    public function __construct(public string $id)
    {
    }
}
