<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Team;

use App\Organisation\Domain\Department\DepartmentId;
use App\Shared\Domain\Exception\ResourceNotFound;

interface TeamRepository
{
    public function add(Team $team): void;

    public function remove(Team $team): void;

    /**
     * @throws ResourceNotFound
     */
    public function get(TeamId $id): Team;

    public function findByName(string $name): ?Team;

    /**
     * @return list<Team> sorted by name
     */
    public function all(): array;

    /**
     * @return list<TeamMember>
     */
    public function members(TeamId $team): array;

    /**
     * @return array<string, int> team ID => member count
     */
    public function memberCounts(): array;

    /**
     * @return list<TeamMember> every team membership of the current tenant
     */
    public function allMembers(): array;

    public function addMember(TeamMember $member): void;

    public function removeMember(TeamMember $member): void;

    public function countWithHomeDepartment(DepartmentId $department): int;
}
