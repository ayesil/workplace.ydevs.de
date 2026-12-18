<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Invitation\InvitationChannel;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Team\TeamId;

final readonly class NewInvitation
{
    /**
     * @param list<string> $roleIds
     */
    public function __construct(
        public InvitationChannel $channel,
        public ?string $email = null,
        public ?string $firstName = null,
        public ?string $personnelNumber = null,
        public ?DepartmentId $department = null,
        public ?TeamId $team = null,
        public array $roleIds = [],
        public ?LocationId $location = null,
    ) {
    }
}
