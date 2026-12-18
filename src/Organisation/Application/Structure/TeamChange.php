<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\UnitStatus;
use App\Shared\Domain\Id\MembershipId;

/** A partial change; the `…Given` flags distinguish "clear" from "keep" for nullable fields. */
final readonly class TeamChange
{
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
        public bool $descriptionGiven = false,
        public ?DepartmentId $home = null,
        public bool $homeGiven = false,
        public ?MembershipId $lead = null,
        public bool $leadGiven = false,
        public ?UnitStatus $status = null,
    ) {
    }
}
