<?php

declare(strict_types=1);

namespace App\Identity\Domain\Session;

use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;

/**
 * Works inside the current tenant only (the tenant filter applies).
 */
interface UserSessionRepository
{
    public function add(UserSession $session): void;

    public function find(UserSessionId $id): ?UserSession;

    /**
     * Sessions of $user that nobody ended yet, most recently used first.
     *
     * @return list<UserSession>
     */
    public function openForUser(UserId $user): array;

    /**
     * Deletes sessions that ended before $endedBefore and sessions without an
     * end whose last activity is older than $lastSeenBefore. Runs across
     * tenants, so the caller must use platform access.
     */
    public function purge(DateTimeImmutable $endedBefore, DateTimeImmutable $lastSeenBefore): int;
}
