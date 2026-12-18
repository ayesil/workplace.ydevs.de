<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Team;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Event\TeamMembershipChanged;
use App\Organisation\Domain\UnitStatus;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** A group of people, possibly across departments (S03-B04). */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_team')]
#[ORM\UniqueConstraint(name: 'uniq_organisation_team_name', columns: ['tenant_id', 'name'])]
class Team implements TenantOwned, RecordsEvents
{
    use EventRecording;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $homeDepartmentId = null;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $leadMembershipId = null;

    #[ORM\Column(length: 20, enumType: UnitStatus::class)]
    private UnitStatus $status = UnitStatus::Active;

    public function __construct(
        TeamId $id,
        TenantId $tenant,
        #[ORM\Column(length: 80)]
        private string $name,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->id = $id->uuid();
        $this->tenantId = $tenant->uuid();
    }

    public function id(): TeamId
    {
        return TeamId::fromUuid($this->id);
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function homeDepartmentId(): ?DepartmentId
    {
        return $this->homeDepartmentId instanceof Uuid ? DepartmentId::fromUuid($this->homeDepartmentId) : null;
    }

    public function leadMembershipId(): ?MembershipId
    {
        return $this->leadMembershipId instanceof Uuid ? MembershipId::fromUuid($this->leadMembershipId) : null;
    }

    public function status(): UnitStatus
    {
        return $this->status;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function change(string $name, ?string $description, ?DepartmentId $homeDepartment, ?MembershipId $lead, UnitStatus $status): void
    {
        $this->name = $name;
        $this->description = $description;
        $this->homeDepartmentId = $homeDepartment?->uuid();
        $this->leadMembershipId = $lead?->uuid();
        $this->status = $status;
    }

    /**
     * @param list<MembershipId> $added
     * @param list<MembershipId> $removed
     */
    public function recordMembersChanged(array $added, array $removed, DateTimeImmutable $now): void
    {
        if ([] !== $added || [] !== $removed) {
            $this->recordThat(new TeamMembershipChanged($this->tenantId(), $this->id(), \count($added), \count($removed), $now));
        }
    }
}
