<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Team;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** One person in one team. */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_team_member')]
#[ORM\UniqueConstraint(name: 'uniq_organisation_team_member', columns: ['tenant_id', 'team_id', 'membership_id'])]
#[ORM\Index(name: 'idx_organisation_team_member_membership', columns: ['tenant_id', 'membership_id'])]
class TeamMember implements TenantOwned
{
    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid')]
    private Uuid $teamId;

    #[ORM\Column(type: 'uuid')]
    #[PersonalData(category: PersonalDataCategory::Employment, retention: 'until the person leaves the team or is anonymised')]
    private Uuid $membershipId;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        TenantId $tenant,
        TeamId $team,
        MembershipId $membership,
        #[ORM\Column]
        private DateTimeImmutable $addedAt,
    ) {
        $this->tenantId = $tenant->uuid();
        $this->teamId = $team->uuid();
        $this->membershipId = $membership->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function teamId(): TeamId
    {
        return TeamId::fromUuid($this->teamId);
    }

    public function membershipId(): MembershipId
    {
        return MembershipId::fromUuid($this->membershipId);
    }

    public function addedAt(): DateTimeImmutable
    {
        return $this->addedAt;
    }
}
