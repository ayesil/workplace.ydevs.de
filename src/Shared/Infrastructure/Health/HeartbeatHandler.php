<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class HeartbeatHandler
{
    public function __construct(private HeartbeatStore $store, private ClockInterface $clock)
    {
    }

    public function __invoke(Heartbeat $heartbeat): void
    {
        $this->store->record($heartbeat->sentAt, $this->clock->now());
    }
}
