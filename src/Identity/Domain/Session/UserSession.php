<?php

declare(strict_types=1);

namespace App\Identity\Domain\Session;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * The server-side record of one sign-in (S01-B15). The PHP session only holds
 * its ID, so revoking this record ends the sign-in on the next request.
 */
#[ORM\Entity]
#[ORM\Table(name: 'identity_user_session')]
#[ORM\Index(name: 'idx_identity_user_session_user', columns: ['tenant_id', 'user_id'])]
#[ORM\Index(name: 'idx_identity_user_session_last_seen', columns: ['last_seen_at'])]
class UserSession implements TenantOwned
{
    /** Activity is written at most once per interval to keep database writes low. */
    public const int TOUCH_INTERVAL_SECONDS = 60;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid')]
    private Uuid $userId;

    #[ORM\Column(type: 'uuid')]
    private Uuid $membershipId;

    #[ORM\Column]
    #[PersonalData(category: PersonalDataCategory::SecurityLog, retention: 'until 30 days after the session ended')]
    private DateTimeImmutable $lastSeenAt;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $endedAt = null;

    #[ORM\Column(length: 20, nullable: true, enumType: SessionEndReason::class)]
    private ?SessionEndReason $endReason = null;

    #[ORM\Column(type: 'smallint', options: ['unsigned' => true])]
    private int $mfaFailedAttempts = 0;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $reauthenticatedAt = null;

    #[ORM\Column(length: 40)]
    #[PersonalData(category: PersonalDataCategory::SecurityLog, retention: 'until 30 days after the session ended')]
    private string $userAgentFamily;

    #[ORM\Column(length: 50, nullable: true)]
    #[PersonalData(category: PersonalDataCategory::SecurityLog, retention: 'until 30 days after the session ended')]
    private ?string $ipPrefix;

    public function __construct(
        UserSessionId $id,
        TenantId $tenant,
        UserId $user,
        MembershipId $membership,
        UserAgentFamily $userAgentFamily,
        ?IpPrefix $ipPrefix,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
        #[ORM\Column]
        private bool $mfaPassed = false,
    ) {
        $this->id = $id->uuid();
        $this->tenantId = $tenant->uuid();
        $this->userId = $user->uuid();
        $this->membershipId = $membership->uuid();
        $this->userAgentFamily = mb_substr($userAgentFamily->value, 0, 40);
        $this->ipPrefix = $ipPrefix?->value;
        $this->lastSeenAt = $createdAt;
    }

    public function id(): UserSessionId
    {
        return UserSessionId::fromUuid($this->id);
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function userId(): UserId
    {
        return UserId::fromUuid($this->userId);
    }

    public function membershipId(): MembershipId
    {
        return MembershipId::fromUuid($this->membershipId);
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function lastSeenAt(): DateTimeImmutable
    {
        return $this->lastSeenAt;
    }

    public function endReason(): ?SessionEndReason
    {
        return $this->endReason;
    }

    public function isEnded(): bool
    {
        return $this->endedAt instanceof DateTimeImmutable;
    }

    public function userAgentFamily(): string
    {
        return $this->userAgentFamily;
    }

    public function ipPrefix(): ?string
    {
        return $this->ipPrefix;
    }

    public function mfaPassed(): bool
    {
        return $this->mfaPassed;
    }

    /**
     * Returns why the session is no longer valid at $now, or null if it is.
     * The idle limit counts from the last recorded activity, the absolute
     * limit from the sign-in.
     */
    public function expiryAt(DateTimeImmutable $now, int $idleSeconds, int $absoluteSeconds): ?SessionEndReason
    {
        if ($this->endReason instanceof SessionEndReason) {
            return $this->endReason;
        }

        if ($now->getTimestamp() - $this->createdAt->getTimestamp() >= $absoluteSeconds) {
            return SessionEndReason::AbsoluteTimeout;
        }

        if ($now->getTimestamp() - $this->lastSeenAt->getTimestamp() >= $idleSeconds) {
            return SessionEndReason::IdleTimeout;
        }

        return null;
    }

    /**
     * Records activity. Returns false when the last write is recent enough that
     * nothing changed.
     */
    public function touch(DateTimeImmutable $now): bool
    {
        if ($now->getTimestamp() - $this->lastSeenAt->getTimestamp() < self::TOUCH_INTERVAL_SECONDS) {
            return false;
        }

        $this->lastSeenAt = $now;

        return true;
    }

    public function passMfa(): void
    {
        $this->mfaPassed = true;
        $this->mfaFailedAttempts = 0;
    }

    /**
     * Counts a wrong MFA code. After $maxAttempts the session ends, so the
     * person has to sign in with the password again (S01-B33).
     */
    public function recordMfaFailure(int $maxAttempts, DateTimeImmutable $now): void
    {
        ++$this->mfaFailedAttempts;
        if ($this->mfaFailedAttempts >= $maxAttempts) {
            $this->end(SessionEndReason::MfaFailed, $now);
        }
    }

    public function reauthenticate(DateTimeImmutable $now): void
    {
        $this->reauthenticatedAt = $now;
    }

    public function isReauthenticatedWithin(int $seconds, DateTimeImmutable $now): bool
    {
        return $this->reauthenticatedAt instanceof DateTimeImmutable && $now->getTimestamp() - $this->reauthenticatedAt->getTimestamp() < $seconds;
    }

    /**
     * The session in another tenant after a tenant switch (S01-B23). Device,
     * network and MFA state carry over; the sign-in time too, so switching
     * never extends the absolute timeout.
     */
    public function continueIn(UserSessionId $id, TenantId $tenant, MembershipId $membership, DateTimeImmutable $now): self
    {
        $next = clone $this;
        $next->id = $id->uuid();
        $next->tenantId = $tenant->uuid();
        $next->membershipId = $membership->uuid();
        $next->lastSeenAt = $now;
        $next->endedAt = null;
        $next->endReason = null;
        $next->mfaFailedAttempts = 0;
        $next->reauthenticatedAt = null;

        return $next;
    }

    /**
     * Ends the session once. A second call keeps the first reason.
     */
    public function end(SessionEndReason $reason, DateTimeImmutable $now): void
    {
        if ($this->isEnded()) {
            return;
        }

        $this->endedAt = $now;
        $this->endReason = $reason;
    }
}
