<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use DateTimeImmutable;

/** Read access to the chains plus the retention purge; there is no update or delete of single entries. */
interface AuditChainRepository
{
    /**
     * @return list<AuditChainHead>
     */
    public function heads(?string $chain = null): array;

    /**
     * @return list<AuditEvent>
     */
    public function events(string $chain, int $afterSequence, int $limit): array;

    /**
     * Deletes the oldest entries of every chain that occurred before $cutoff
     * and moves the chain's anchor to the last deleted entry.
     */
    public function purgeBefore(DateTimeImmutable $cutoff, int $batch = 1000): int;
}
