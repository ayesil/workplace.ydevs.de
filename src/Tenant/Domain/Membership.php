<?php

declare(strict_types=1);

namespace App\Tenant\Domain;

use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use App\Tenant\Domain\Event\MembershipActivated;
use App\Tenant\Domain\Event\MembershipAnonymised;
use App\Tenant\Domain\Event\MembershipSuspended;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Links an account to a tenant (S01-B12). Only active memberships can sign in.
 * The user is referenced by ID only, so the Tenant module does not depend on
 * Identity entities.
 */
#[ORM\Entity]
#[ORM\Table(name: 'tenant_membership')]
#[ORM\UniqueConstraint(name: 'uniq_tenant_membership_user', columns: ['tenant_id', 'user_id'])]
#[ORM\Index(name: 'idx_tenant_membership_status', columns: ['tenant_id', 'status'])]
class Membership implements TenantOwned, RecordsEvents
{
    use EventRecording;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid')]
    #[PersonalData(category: PersonalDataCategory::Employment, retention: 'until the membership is removed; anonymised with the account')]
    private Uuid $userId;

    #[ORM\Column(length: 20, enumType: MembershipStatus::class)]
    private MembershipStatus $status = MembershipStatus::Invited;

    #[ORM\Column(nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Employment, retention: 'until the membership is removed')]
    private ?DateTimeImmutable $joinedAt = null;

    /** Start of the retention period before anonymisation (S03-B16). */
    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $suspendedAt = null;

    public function __construct(MembershipId $id, TenantId $tenant, UserId $user, #[ORM\Column]
        private DateTimeImmutable $createdAt)
    {
        $this->id = $id->uuid();
        $this->tenantId = $tenant->uuid();
        $this->userId = $user->uuid();
    }

    public function id(): MembershipId
    {
        return MembershipId::fromUuid($this->id);
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function userId(): UserId
    {
        return UserId::fromUuid($this->userId);
    }

    public function status(): MembershipStatus
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return MembershipStatus::Active === $this->status;
    }

    public function joinedAt(): ?DateTimeImmutable
    {
        return $this->joinedAt;
    }

    public function activate(DateTimeImmutable $now): void
    {
        $this->transitionTo(MembershipStatus::Active);
        $this->joinedAt ??= $now;
        $this->suspendedAt = null;
        $this->recordThat(new MembershipActivated($this->tenantId(), $this->id(), $this->userId(), $now));
    }

    public function suspend(DateTimeImmutable $now): void
    {
        $this->transitionTo(MembershipStatus::Suspended);
        $this->suspendedAt = $now;
        $this->recordThat(new MembershipSuspended($this->tenantId(), $this->id(), $this->userId(), $now));
    }

    public function remove(): void
    {
        $this->transitionTo(MembershipStatus::Removed);
    }

    public function suspendedAt(): ?DateTimeImmutable
    {
        return $this->suspendedAt;
    }

    /**
     * Cuts the link to the account (S03-B16, B19). The row stays so that
     * content keeps an author ("Ehemalige:r Mitarbeiter:in"); the user ID
     * becomes a random ID that belongs to no account.
     */
    public function anonymise(UserId $placeholder, DateTimeImmutable $now): void
    {
        $this->transitionTo(MembershipStatus::Removed);
        $this->userId = $placeholder->uuid();
        $this->joinedAt = null;
        $this->suspendedAt = null;
        $this->recordThat(new MembershipAnonymised($this->tenantId(), $this->id(), $now));
    }

    private function transitionTo(MembershipStatus $next): void
    {
        if (!$this->status->canBecome($next)) {
            throw InvalidMembershipTransition::between($this->status, $next);
        }

        $this->status = $next;
    }
}
