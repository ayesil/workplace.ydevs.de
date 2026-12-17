<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

interface RecordsEvents
{
    /**
     * Returns the recorded events and forgets them.
     *
     * @return list<DomainEvent>
     */
    public function releaseEvents(): array;
}
