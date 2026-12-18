<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Profile;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Location\LocationId;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Where a member works (S03-B05): job title, department, location, manager
 * and personnel number. One per membership; created on the first change.
 */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_profile')]
#[ORM\UniqueConstraint(name: 'uniq_organisation_profile_membership', columns: ['tenant_id', 'membership_id'])]
#[ORM\UniqueConstraint(name: 'uniq_organisation_profile_personnel_number', columns: ['tenant_id', 'personnel_number'])]
#[ORM\Index(name: 'idx_organisation_profile_department', columns: ['tenant_id', 'department_id'])]
#[ORM\Index(name: 'idx_organisation_profile_location', columns: ['tenant_id', 'location_id'])]
#[ORM\Index(name: 'idx_organisation_profile_manager', columns: ['tenant_id', 'manager_membership_id'])]
class OrgProfile implements TenantOwned
{
    public const string PERSONNEL_NUMBER_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,29}$/';

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid')]
    private Uuid $membershipId;

    #[ORM\Column(length: 80, nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Employment, retention: 'until the membership is anonymised')]
    private ?string $jobTitle = null;

    #[ORM\Column(type: 'uuid', nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Employment, retention: 'until the membership is anonymised')]
    private ?Uuid $departmentId = null;

    #[ORM\Column(type: 'uuid', nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Employment, retention: 'until the membership is anonymised')]
    private ?Uuid $locationId = null;

    #[ORM\Column(type: 'uuid', nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Employment, retention: 'until the membership is anonymised')]
    private ?Uuid $managerMembershipId = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Identity, retention: 'until the membership is anonymised')]
    private ?string $personnelNumber = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Employment, retention: 'until the membership is anonymised')]
    private ?DateTimeImmutable $startDate = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        TenantId $tenant,
        MembershipId $membership,
        #[ORM\Column]
        private DateTimeImmutable $updatedAt,
    ) {
        $this->tenantId = $tenant->uuid();
        $this->membershipId = $membership->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function membershipId(): MembershipId
    {
        return MembershipId::fromUuid($this->membershipId);
    }

    public function jobTitle(): ?string
    {
        return $this->jobTitle;
    }

    public function departmentId(): ?DepartmentId
    {
        return $this->departmentId instanceof Uuid ? DepartmentId::fromUuid($this->departmentId) : null;
    }

    public function locationId(): ?LocationId
    {
        return $this->locationId instanceof Uuid ? LocationId::fromUuid($this->locationId) : null;
    }

    public function managerMembershipId(): ?MembershipId
    {
        return $this->managerMembershipId instanceof Uuid ? MembershipId::fromUuid($this->managerMembershipId) : null;
    }

    public function personnelNumber(): ?string
    {
        return $this->personnelNumber;
    }

    public function startDate(): ?DateTimeImmutable
    {
        return $this->startDate;
    }

    public function change(ProfileData $data, DateTimeImmutable $now): void
    {
        $this->jobTitle = $data->jobTitle;
        $this->departmentId = $data->department?->uuid();
        $this->locationId = $data->location?->uuid();
        $this->managerMembershipId = $data->manager?->uuid();
        $this->personnelNumber = $data->personnelNumber;
        $this->startDate = $data->startDate;
        $this->updatedAt = $now;
    }

    public function data(): ProfileData
    {
        return new ProfileData($this->jobTitle, $this->departmentId(), $this->locationId(), $this->managerMembershipId(), $this->personnelNumber, $this->startDate);
    }
}
