<?php

declare(strict_types=1);

namespace App\Organisation\Application\Api;

use App\Organisation\Domain\Department\Department;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\Profile\OrgProfile;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Organisation\Domain\Team\TeamRepository;
use App\Shared\Application\Permission\Scope;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Api\TenantDirectory;

/**
 * Organisation data for other modules (S03-B23): audiences, scopes, managers.
 * Works in the current tenant and counts only active members. Every method
 * runs a fixed number of queries, independent of the member count.
 */
final readonly class OrganisationFacade
{
    public function __construct(
        private TenantDirectory $directory,
        private OrgProfileRepository $profiles,
        private DepartmentRepository $departments,
        private TeamRepository $teams,
    ) {
    }

    /**
     * @return list<MembershipId> sorted by ID, without duplicates
     */
    public function resolveAudience(AudienceSpec $spec): array
    {
        $active = $this->activeMemberships();
        if ($spec->everyone) {
            return $this->sorted(array_keys($active));
        }

        $selected = array_fill_keys($spec->membershipIds, true);
        foreach ($this->teams->allMembers() as $member) {
            if (\in_array($member->teamId()->toString(), $spec->teamIds, true)) {
                $selected[$member->membershipId()->toString()] = true;
            }
        }

        $roots = array_values(array_filter($this->departments->all(), static fn (Department $department): bool => \in_array($department->id()->toString(), $spec->departmentIds, true)));
        if ([] !== $spec->locationIds || [] !== $roots) {
            $paths = $this->departmentPaths();
            foreach ($this->profiles->all() as $profile) {
                if ($this->profileMatches($profile, $spec->locationIds, $roots, $paths)) {
                    $selected[$profile->membershipId()->toString()] = true;
                }
            }
        }

        return $this->sorted(array_keys(array_intersect_key($selected, $active)));
    }

    /** Whether an active member lies inside a location, department (with sub-departments) or team scope. */
    public function isInScope(MembershipId $member, Scope $scope): bool
    {
        $units = $this->unitsOf($member);
        if (!$units instanceof MemberUnits) {
            return false;
        }

        return match ($scope->type) {
            'location' => $units->locationId === $scope->id,
            'department' => \in_array($scope->id, $units->departmentPath, true),
            'team' => \in_array($scope->id, $units->teamIds, true),
            default => false,
        };
    }

    /** The manager from the profile, if both are active members. */
    public function managerOf(MembershipId $member): ?MembershipId
    {
        return $this->unitsOf($member)?->managerId;
    }

    /** Null for unknown and inactive members. */
    public function unitsOf(MembershipId $member): ?MemberUnits
    {
        $active = $this->activeMemberships();
        if (!isset($active[$member->toString()])) {
            return null;
        }

        $profile = $this->profiles->forMembership($member);
        $departmentId = $profile?->departmentId()?->toString();
        $path = null === $departmentId ? [] : ($this->departmentPaths()[$departmentId] ?? []);
        $teamIds = [];
        foreach ($this->teams->allMembers() as $teamMember) {
            if ($teamMember->membershipId()->equals($member)) {
                $teamIds[] = $teamMember->teamId()->toString();
            }
        }
        sort($teamIds);
        $manager = $profile?->managerMembershipId();

        return new MemberUnits(
            $member,
            $profile?->locationId()?->toString(),
            $departmentId,
            $path,
            $teamIds,
            $manager instanceof MembershipId && isset($active[$manager->toString()]) ? $manager : null,
        );
    }

    /**
     * @return array<string, true> active membership IDs
     */
    private function activeMemberships(): array
    {
        $active = [];
        foreach ($this->directory->members() as $member) {
            if ('active' === $member->status) {
                $active[$member->membershipId->toString()] = true;
            }
        }

        return $active;
    }

    /**
     * @return array<string, list<string>> department ID => IDs from the root down to the department
     */
    private function departmentPaths(): array
    {
        $paths = [];
        foreach ($this->departments->all() as $department) {
            $paths[$department->id()->toString()] = array_values(array_filter(explode('/', $department->path()), static fn (string $id): bool => '' !== $id));
        }

        return $paths;
    }

    /**
     * @param list<string>                $locationIds
     * @param list<Department>            $roots
     * @param array<string, list<string>> $paths
     */
    private function profileMatches(OrgProfile $profile, array $locationIds, array $roots, array $paths): bool
    {
        if (\in_array($profile->locationId()?->toString(), $locationIds, true)) {
            return true;
        }
        $department = $profile->departmentId()?->toString();
        if (null === $department) {
            return false;
        }

        return array_any($roots, static fn (Department $root): bool => \in_array($root->id()->toString(), $paths[$department] ?? [], true));
    }

    /**
     * @param list<string> $ids
     *
     * @return list<MembershipId>
     */
    private function sorted(array $ids): array
    {
        sort($ids);

        return array_map(MembershipId::fromString(...), $ids);
    }
}
