<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use App\Shared\Application\Message\AsyncMessage;
use DateTimeImmutable;

/**
 * Sent every minute by the scheduler through the async queue. Its handling
 * time proves that cron, scheduler and queue consumption all work.
 */
final readonly class Heartbeat implements AsyncMessage
{
    public function __construct(public DateTimeImmutable $sentAt)
    {
    }
}
