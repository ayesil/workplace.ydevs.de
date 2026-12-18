<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use App\Organisation\Domain\Profile\OrgProfile;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class InvitationRequest
{
    /**
     * @param list<string> $roleIds
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Choice(choices: ['email', 'qr', 'code'])]
        public string $channel = '',
        #[Assert\Email]
        #[Assert\Length(max: 254)]
        public ?string $email = null,
        #[Assert\Length(max: 80)]
        public ?string $firstName = null,
        #[Assert\Regex(OrgProfile::PERSONNEL_NUMBER_PATTERN, message: 'validation.personnel_number.format')]
        public ?string $personnelNumber = null,
        #[Assert\Uuid]
        public ?string $departmentId = null,
        #[Assert\Uuid]
        public ?string $teamId = null,
        #[Assert\Uuid]
        public ?string $locationId = null,
        #[Assert\Count(max: 10)]
        #[Assert\All([new Assert\Uuid()])]
        public array $roleIds = [],
    ) {
    }
}
