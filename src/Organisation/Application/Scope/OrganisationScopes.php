<?php

declare(strict_types=1);

namespace App\Organisation\Application\Scope;

use App\Organisation\Application\People\UserRow;
use App\Organisation\Domain\Department\Department;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Location\LocationRepository;
use App\Organisation\Domain\Profile\ProfileData;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\Domain\Team\TeamRepository;
use App\Shared\Application\Permission\PermissionGrant;
use App\Shared\Application\Permission\Scope;
use App\Shared\Application\Permission\ScopeHierarchy;
use App\Shared\Domain\Exception\ResourceNotFound;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * The scope rules of module spec §5.1 in one place (S03-B11, S03-S02):
 * a location scope covers the people of that location, a department scope
 * the department and all sub-departments, a team scope the team members.
 */
#[AsAlias(ScopeHierarchy::class)]
final readonly class OrganisationScopes implements ScopeHierarchy
{
    public function __construct(
        private DepartmentRepository $departments,
        private LocationRepository $locations,
        private TeamRepository $teams,
    ) {
    }

    public function exists(Scope $scope): bool
    {
        try {
            match ($scope->type) {
                'location' => $this->locations->get(LocationId::fromString($scope->id)),
                'department' => $this->departments->get(DepartmentId::fromString($scope->id)),
                default => $this->teams->get(TeamId::fromString($scope->id)),
            };

            return true;
        } catch (ResourceNotFound) {
            return false;
        }
    }

    public function contains(Scope $outer, Scope $inner): bool
    {
        if ($outer->equals($inner)) {
            return true;
        }
        if ('department' !== $outer->type) {
            return false;
        }
        $root = $this->department($outer->id);
        if (!$root instanceof Department) {
            return false;
        }

        return match ($inner->type) {
            'department' => $this->within($root, $inner->id),
            'team' => $this->teamWithin($root, $inner->id),
            default => false,
        };
    }

    /**
     * Whether a person with $profile and $teamIds lies inside the grant.
     *
     * @param list<string> $teamIds
     */
    public function covers(PermissionGrant $grant, ProfileData $profile, array $teamIds): bool
    {
        if ($grant->everywhere) {
            return true;
        }
        foreach ($grant->scopes as $scope) {
            $inside = match ($scope->type) {
                'location' => $profile->location?->toString() === $scope->id,
                'team' => \in_array($scope->id, $teamIds, true),
                default => $profile->department instanceof DepartmentId && ($root = $this->department($scope->id)) instanceof Department && $this->within($root, $profile->department->toString()),
            };
            if ($inside) {
                return true;
            }
        }

        return false;
    }

    public function coversRow(PermissionGrant $grant, UserRow $row): bool
    {
        return $this->covers($grant, $row->profile, $row->teamIds);
    }

    /** Whether a unit chosen for an invitation lies inside the grant. */
    public function coversUnits(PermissionGrant $grant, ?DepartmentId $department, ?TeamId $team, ?LocationId $location): bool
    {
        return $this->covers($grant, new ProfileData(department: $department, location: $location), $team instanceof TeamId ? [$team->toString()] : []);
    }

    private function department(string $id): ?Department
    {
        try {
            return $this->departments->get(DepartmentId::fromString($id));
        } catch (ResourceNotFound) {
            return null;
        }
    }

    private function within(Department $root, string $departmentId): bool
    {
        $department = $this->department($departmentId);

        return $department instanceof Department && $root->contains($department);
    }

    private function teamWithin(Department $root, string $teamId): bool
    {
        try {
            $home = $this->teams->get(TeamId::fromString($teamId))->homeDepartmentId();
        } catch (ResourceNotFound) {
            return false;
        }

        return $home instanceof DepartmentId && $this->within($root, $home->toString());
    }
}
