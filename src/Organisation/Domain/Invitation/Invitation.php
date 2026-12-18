<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Invitation;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Event\InvitationAccepted;
use App\Organisation\Domain\Event\InvitationCreated;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Team\TeamId;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * An invitation to join the company (S03-B07). The secret token and the
 * fallback code live only as hashes in `InvitationToken`. State machine:
 * pending → accepted | revoked | expired; all three are final.
 */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_invitation')]
#[ORM\Index(name: 'idx_organisation_invitation_status', columns: ['tenant_id', 'status'])]
#[ORM\Index(name: 'idx_organisation_invitation_mail', columns: ['mail_status', 'mail_queued_at'])]
class Invitation implements TenantOwned, RecordsEvents
{
    use EventRecording;

    public const int DEFAULT_VALID_DAYS = 14;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(length: 20, enumType: InvitationStatus::class)]
    private InvitationStatus $status = InvitationStatus::Pending;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $departmentId;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $teamId;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $locationId = null;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $roleIds;

    #[ORM\Column(length: 20, enumType: MailStatus::class)]
    private MailStatus $mailStatus = MailStatus::None;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $mailQueuedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $mailSentAt = null;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $acceptedMembershipId = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $closedAt = null;

    /**
     * @param list<string> $roleIds
     */
    public function __construct(
        InvitationId $id,
        TenantId $tenant,
        #[ORM\Column(length: 10, enumType: InvitationChannel::class)]
        private InvitationChannel $channel,
        #[ORM\Column(length: 254, nullable: true)]
        #[PersonalData(category: PersonalDataCategory::Contact, retention: 'deleted 30 days after the invitation is closed')]
        private ?string $email,
        #[ORM\Column(length: 80, nullable: true)]
        #[PersonalData(category: PersonalDataCategory::Identity, retention: 'deleted 30 days after the invitation is closed')]
        private ?string $firstName,
        #[ORM\Column(length: 30, nullable: true)]
        #[PersonalData(category: PersonalDataCategory::Identity, retention: 'deleted 30 days after the invitation is closed')]
        private ?string $personnelNumber,
        ?DepartmentId $department,
        ?TeamId $team,
        array $roleIds,
        #[ORM\Column(type: 'uuid', nullable: true)]
        private ?Uuid $invitedBy,
        #[ORM\Column]
        private DateTimeImmutable $expiresAt,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->id = $id->uuid();
        $this->tenantId = $tenant->uuid();
        $this->departmentId = $department?->uuid();
        $this->teamId = $team?->uuid();
        $this->roleIds = array_values($roleIds);
        if (InvitationChannel::Email === $channel) {
            $this->mailStatus = MailStatus::Queued;
            $this->mailQueuedAt = $createdAt;
        }
        $this->recordThat(new InvitationCreated($tenant, $id, $channel->value, $createdAt));
    }

    public function id(): InvitationId
    {
        return InvitationId::fromUuid($this->id);
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function channel(): InvitationChannel
    {
        return $this->channel;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function firstName(): ?string
    {
        return $this->firstName;
    }

    public function personnelNumber(): ?string
    {
        return $this->personnelNumber;
    }

    public function departmentId(): ?DepartmentId
    {
        return $this->departmentId instanceof Uuid ? DepartmentId::fromUuid($this->departmentId) : null;
    }

    public function locationId(): ?LocationId
    {
        return $this->locationId instanceof Uuid ? LocationId::fromUuid($this->locationId) : null;
    }

    /** Set at creation only; a location preset keeps the person inside a location-scoped admin's scope. */
    public function presetLocation(?LocationId $location): void
    {
        $this->locationId = $location?->uuid();
    }

    public function teamId(): ?TeamId
    {
        return $this->teamId instanceof Uuid ? TeamId::fromUuid($this->teamId) : null;
    }

    /**
     * @return list<string>
     */
    public function roleIds(): array
    {
        return $this->roleIds;
    }

    public function invitedBy(): ?MembershipId
    {
        return $this->invitedBy instanceof Uuid ? MembershipId::fromUuid($this->invitedBy) : null;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function mailStatus(): MailStatus
    {
        return $this->mailStatus;
    }

    public function mailSentAt(): ?DateTimeImmutable
    {
        return $this->mailSentAt;
    }

    public function acceptedMembershipId(): ?MembershipId
    {
        return $this->acceptedMembershipId instanceof Uuid ? MembershipId::fromUuid($this->acceptedMembershipId) : null;
    }

    public function closedAt(): ?DateTimeImmutable
    {
        return $this->closedAt;
    }

    /** The status as the user sees it: a pending invitation past its expiry is expired. */
    public function status(DateTimeImmutable $now): InvitationStatus
    {
        return InvitationStatus::Pending === $this->status && $this->expiresAt <= $now ? InvitationStatus::Expired : $this->status;
    }

    public function isUsable(DateTimeImmutable $now): bool
    {
        return InvitationStatus::Pending === $this->status($now);
    }

    /** A new link or card: the old token stops working (the caller replaces it), the expiry starts again. */
    public function renew(DateTimeImmutable $expiresAt, DateTimeImmutable $now): void
    {
        $this->assertPending($now);
        $this->expiresAt = $expiresAt;
        if (InvitationChannel::Email === $this->channel) {
            $this->mailStatus = MailStatus::Queued;
            $this->mailQueuedAt = $now;
        }
    }

    public function markMailSent(DateTimeImmutable $now): void
    {
        $this->mailStatus = MailStatus::Sent;
        $this->mailSentAt = $now;
    }

    public function revoke(DateTimeImmutable $now): void
    {
        $this->assertPending($now);
        $this->status = InvitationStatus::Revoked;
        $this->closedAt = $now;
        $this->mailStatus = MailStatus::Sent === $this->mailStatus ? MailStatus::Sent : MailStatus::None;
    }

    public function accept(MembershipId $membership, DateTimeImmutable $now): void
    {
        $this->assertPending($now);
        $this->status = InvitationStatus::Accepted;
        $this->acceptedMembershipId = $membership->uuid();
        $this->closedAt = $now;
        $this->recordThat(new InvitationAccepted($this->tenantId(), $this->id(), $membership, $now));
    }

    /** Called by the expiry job; idempotent. */
    public function expire(DateTimeImmutable $now): void
    {
        if (InvitationStatus::Pending === $this->status && $this->expiresAt <= $now) {
            $this->status = InvitationStatus::Expired;
            $this->closedAt = $this->expiresAt;
            $this->mailStatus = MailStatus::Sent === $this->mailStatus ? MailStatus::Sent : MailStatus::None;
        }
    }

    /** Data minimisation: personal fields go 30 days after the invitation is closed. */
    public function forgetPersonalData(): void
    {
        $this->email = null;
        $this->firstName = null;
        $this->personnelNumber = null;
    }

    private function assertPending(DateTimeImmutable $now): void
    {
        if (!$this->isUsable($now)) {
            throw InvalidInvitationTransition::from($this->status($now));
        }
    }
}
