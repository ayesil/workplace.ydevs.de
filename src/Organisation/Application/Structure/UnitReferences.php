<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Holiday\CompanyDayRepository;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Organisation\Domain\Team\TeamRepository;

/**
 * Answers "may this unit be deleted?" (S03-B02, B03). Content modules
 * (Step 05+) refer to units through audiences and archive instead of delete.
 */
final readonly class UnitReferences
{
    public function __construct(
        private TeamRepository $teams,
        private OrgProfileRepository $profiles,
        private CompanyDayRepository $companyDays,
    ) {
    }

    public function locationInUse(LocationId $location): bool
    {
        return $this->profiles->countWithLocation($location) > 0 || $this->companyDays->locationInUse($location);
    }

    public function departmentInUse(DepartmentId $department): bool
    {
        return $this->teams->countWithHomeDepartment($department) > 0 || $this->profiles->countWithDepartment($department) > 0;
    }
}
