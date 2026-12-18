<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Profile;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Location\LocationId;
use App\Shared\Domain\Id\MembershipId;

interface OrgProfileRepository
{
    public function add(OrgProfile $profile): void;

    public function forMembership(MembershipId $membership): ?OrgProfile;

    public function findByPersonnelNumber(string $personnelNumber): ?OrgProfile;

    /**
     * @return array<string, OrgProfile> membership ID => profile
     */
    public function all(): array;

    public function countWithLocation(LocationId $location): int;

    public function countWithDepartment(DepartmentId $department): int;
}
