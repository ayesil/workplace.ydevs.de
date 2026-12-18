<?php

declare(strict_types=1);

namespace App\Organisation\Application\Api;

use App\Shared\Domain\Id\MembershipId;

/** Where a member sits in the organisation (S03-B23). */
final readonly class MemberUnits
{
    /**
     * @param list<string> $departmentPath department IDs from the root to the own department
     * @param list<string> $teamIds
     */
    public function __construct(
        public MembershipId $membershipId,
        public ?string $locationId,
        public ?string $departmentId,
        public array $departmentPath,
        public array $teamIds,
        public ?MembershipId $managerId,
    ) {
    }
}
