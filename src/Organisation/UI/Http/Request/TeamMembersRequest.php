<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use App\Organisation\Application\Structure\ManageTeams;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class TeamMembersRequest
{
    /**
     * @param list<string> $membershipIds
     */
    public function __construct(
        #[Assert\Count(max: ManageTeams::MAX_MEMBERS)]
        #[Assert\All([new Assert\Uuid()])]
        public array $membershipIds = [],
    ) {
    }
}
