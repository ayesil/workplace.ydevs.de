<?php

declare(strict_types=1);

namespace App\Platform\Domain;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

interface BreakGlassGrantRepository
{
    public function add(BreakGlassGrant $grant): void;

    public function find(Uuid $id): ?BreakGlassGrant;

    public function findByEntryTokenHash(string $hash): ?BreakGlassGrant;

    /**
     * Grants that expired but are not marked as ended yet.
     *
     * @return list<BreakGlassGrant>
     */
    public function expiredOpen(DateTimeImmutable $now): array;
}
