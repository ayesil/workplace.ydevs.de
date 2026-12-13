<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsPeriodicTask(frequency: 60, schedule: 'default')]
final readonly class HeartbeatTask
{
    public function __construct(private MessageBusInterface $bus, private ClockInterface $clock)
    {
    }

    public function __invoke(): void
    {
        $this->bus->dispatch(new Heartbeat($this->clock->now()));
    }
}
