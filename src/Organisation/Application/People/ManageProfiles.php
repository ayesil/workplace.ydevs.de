<?php

declare(strict_types=1);

namespace App\Organisation\Application\People;

use App\Organisation\Application\Structure\OrganisationProblem;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Location\LocationRepository;
use App\Organisation\Domain\Profile\OrgProfile;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Organisation\Domain\Profile\ProfileData;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Api\TenantDirectory;
use Psr\Clock\ClockInterface;

/** Profiles of members (S03-B05): references exist, personnel numbers are unique, no manager cycles. */
final readonly class ManageProfiles
{
    public function __construct(
        private OrgProfileRepository $profiles,
        private DepartmentRepository $departments,
        private LocationRepository $locations,
        private TenantDirectory $tenants,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * @throws ResourceNotFound when the membership is not one of the current tenant
     */
    public function current(MembershipId $membership): ProfileData
    {
        $this->assertMemberOrNotFound($membership);

        return $this->profiles->forMembership($membership)?->data() ?? new ProfileData();
    }

    public function update(MembershipId $membership, ProfileData $data): ProfileData
    {
        return $this->transactions->run(function () use ($membership, $data): ProfileData {
            $this->assertMemberOrNotFound($membership);
            $this->assertReferences($membership, $data);

            $profile = $this->profiles->forMembership($membership);
            $before = $profile?->data() ?? new ProfileData();
            $changed = $data->changedFrom($before);
            if ([] === $changed) {
                return $before;
            }

            if (!$profile instanceof OrgProfile) {
                $profile = new OrgProfile($this->ids->generate(), $this->tenantContext->tenantId(), $membership, $this->clock->now());
                $this->profiles->add($profile);
            }
            $profile->change($data, $this->clock->now());
            $this->audit->record(AuditAction::ProfileChanged, ['changed' => $changed], 'Membership', $membership->toString());

            return $profile->data();
        });
    }

    private function assertMemberOrNotFound(MembershipId $membership): void
    {
        if (!$this->tenants->isMember($membership)) {
            throw ResourceNotFound::of('Membership');
        }
    }

    private function assertReferences(MembershipId $membership, ProfileData $data): void
    {
        try {
            if ($data->department instanceof DepartmentId) {
                $this->departments->get($data->department);
            }
            if ($data->location instanceof LocationId) {
                $this->locations->get($data->location);
            }
        } catch (ResourceNotFound) {
            throw OrganisationProblem::unknownUnit();
        }

        if (null !== $data->personnelNumber) {
            $holder = $this->profiles->findByPersonnelNumber($data->personnelNumber);
            if ($holder instanceof OrgProfile && !$holder->membershipId()->equals($membership)) {
                throw OrganisationProblem::personnelNumberTaken();
            }
        }

        if ($data->manager instanceof MembershipId) {
            if (!$this->tenants->isMember($data->manager)) {
                throw OrganisationProblem::unknownMember();
            }
            $this->assertNoManagerCycle($membership, $data->manager);
        }
    }

    /** Walks up from the new manager; reaching $membership means a cycle. */
    private function assertNoManagerCycle(MembershipId $membership, MembershipId $manager): void
    {
        $profiles = $this->profiles->all();
        $seen = [];
        for ($current = $manager; null !== $current; $current = ($profiles[$current->toString()] ?? null)?->managerMembershipId()) {
            if ($current->equals($membership) || isset($seen[$current->toString()])) {
                throw OrganisationProblem::managerCycle();
            }
            $seen[$current->toString()] = true;
        }
    }
}
