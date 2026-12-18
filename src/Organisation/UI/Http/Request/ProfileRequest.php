<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use App\Organisation\Domain\Profile\OrgProfile;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ProfileRequest
{
    public function __construct(
        #[Assert\Length(max: 80)]
        public ?string $jobTitle = null,
        #[Assert\Uuid]
        public ?string $departmentId = null,
        #[Assert\Uuid]
        public ?string $locationId = null,
        #[Assert\Uuid]
        public ?string $managerMembershipId = null,
        #[Assert\Regex(OrgProfile::PERSONNEL_NUMBER_PATTERN, message: 'validation.personnel_number.format')]
        public ?string $personnelNumber = null,
        #[Assert\Date]
        public ?string $startDate = null,
    ) {
    }
}
