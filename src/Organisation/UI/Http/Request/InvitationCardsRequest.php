<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use App\Organisation\Application\Invitation\ManageInvitations;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class InvitationCardsRequest
{
    /**
     * @param list<string> $invitationIds
     */
    public function __construct(
        #[Assert\Count(min: 1, max: ManageInvitations::MAX_CARDS)]
        #[Assert\All([new Assert\Uuid()])]
        public array $invitationIds = [],
    ) {
    }
}
