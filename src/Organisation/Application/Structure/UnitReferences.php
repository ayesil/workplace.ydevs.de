<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Team\TeamRepository;

/**
 * Answers "may this unit be deleted?" (S03-B02, B03). Profiles join the
 * checks when they arrive; content modules (Step 05+) add their own references
 * through the audience model and archive instead of delete.
 */
final readonly class UnitReferences
{
    public function __construct(private TeamRepository $teams)
    {
    }

    public function departmentInUse(DepartmentId $department): bool
    {
        return $this->teams->countWithHomeDepartment($department) > 0;
    }
}
