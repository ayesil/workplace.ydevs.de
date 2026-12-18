<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\Team\Team;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\Domain\Team\TeamMember;
use App\Organisation\Domain\Team\TeamRepository;
use App\Organisation\Domain\UnitStatus;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Api\TenantDirectory;
use Psr\Clock\ClockInterface;

/** Teams and their members (S03-B04). */
final readonly class ManageTeams
{
    public const int MAX_MEMBERS = 500;

    public function __construct(
        private TeamRepository $teams,
        private DepartmentRepository $departments,
        private TenantDirectory $tenants,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    public function create(string $name, ?string $description, ?DepartmentId $home, ?MembershipId $lead): Team
    {
        return $this->transactions->run(function () use ($name, $description, $home, $lead): Team {
            if ($this->teams->findByName($name) instanceof Team) {
                throw OrganisationProblem::nameTaken();
            }
            $this->assertDepartment($home);
            $this->assertMember($lead);

            $team = new Team(TeamId::fromUuid($this->ids->generate()), $this->tenantContext->tenantId(), $name, $this->clock->now());
            $team->change($name, $description, $home, $lead, UnitStatus::Active);
            $this->teams->add($team);
            $this->audit->record(AuditAction::TeamCreated, ['name' => $name], 'Team', $team->id()->toString());

            return $team;
        });
    }

    public function update(TeamId $id, TeamChange $change): Team
    {
        return $this->transactions->run(function () use ($id, $change): Team {
            $team = $this->teams->get($id);
            $name = $change->name ?? $team->name();
            $other = $this->teams->findByName($name);
            if ($other instanceof Team && !$other->id()->equals($id)) {
                throw OrganisationProblem::nameTaken();
            }
            $home = $change->homeGiven ? $change->home : $team->homeDepartmentId();
            $lead = $change->leadGiven ? $change->lead : $team->leadMembershipId();
            $this->assertDepartment($home);
            $this->assertMember($lead);

            $after = ['name' => $name, 'description' => $change->descriptionGiven ? $change->description : $team->description(), 'homeDepartment' => $home?->toString(), 'lead' => $lead?->toString(), 'status' => $change->status ?? $team->status()];
            $before = ['name' => $team->name(), 'description' => $team->description(), 'homeDepartment' => $team->homeDepartmentId()?->toString(), 'lead' => $team->leadMembershipId()?->toString(), 'status' => $team->status()];
            $changed = array_keys(array_filter($after, static fn (mixed $value, string $key): bool => $value !== $before[$key], \ARRAY_FILTER_USE_BOTH));

            $team->change($name, $after['description'], $home, $lead, $after['status']);
            if ([] !== $changed) {
                $this->audit->record(AuditAction::TeamChanged, ['changed' => $changed], 'Team', $id->toString());
            }

            return $team;
        });
    }

    /**
     * Replaces the members of a team.
     *
     * @param list<MembershipId> $memberships
     */
    public function replaceMembers(TeamId $id, array $memberships): Team
    {
        return $this->transactions->run(function () use ($id, $memberships): Team {
            $team = $this->teams->get($id);
            $wanted = [];
            foreach ($memberships as $membership) {
                $this->assertMember($membership);
                $wanted[$membership->toString()] = $membership;
            }

            $current = [];
            foreach ($this->teams->members($id) as $member) {
                $current[$member->membershipId()->toString()] = $member;
            }

            $removed = [];
            foreach (array_diff_key($current, $wanted) as $member) {
                $this->teams->removeMember($member);
                $removed[] = $member->membershipId();
            }
            $added = [];
            foreach (array_diff_key($wanted, $current) as $membership) {
                $this->teams->addMember(new TeamMember($this->ids->generate(), $this->tenantContext->tenantId(), $id, $membership, $this->clock->now()));
                $added[] = $membership;
            }

            $team->recordMembersChanged($added, $removed, $this->clock->now());
            if ([] !== $added || [] !== $removed) {
                $this->audit->record(AuditAction::TeamMembersChanged, ['added' => \count($added), 'removed' => \count($removed)], 'Team', $id->toString());
            }

            return $team;
        });
    }

    public function delete(TeamId $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $team = $this->teams->get($id);
            $this->teams->remove($team);
            $this->audit->record(AuditAction::TeamDeleted, ['name' => $team->name()], 'Team', $id->toString());
        });
    }

    private function assertDepartment(?DepartmentId $department): void
    {
        if (!$department instanceof DepartmentId) {
            return;
        }
        try {
            $this->departments->get($department);
        } catch (ResourceNotFound) {
            throw OrganisationProblem::unknownUnit();
        }
    }

    private function assertMember(?MembershipId $membership): void
    {
        if ($membership instanceof MembershipId && !$this->tenants->isMember($membership)) {
            throw OrganisationProblem::unknownMember();
        }
    }
}
