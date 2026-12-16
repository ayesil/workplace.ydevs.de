<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

/**
 * Default implementation of RecordsEvents for aggregates. The property is not
 * mapped, so Doctrine ignores it.
 */
trait EventRecording
{
    /** @var list<DomainEvent> */
    private array $recordedEvents = [];

    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    protected function recordThat(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }
}
