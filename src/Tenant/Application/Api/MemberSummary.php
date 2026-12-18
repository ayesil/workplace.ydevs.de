<?php

declare(strict_types=1);

namespace App\Tenant\Application\Api;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;

final readonly class MemberSummary
{
    /**
     * @param string                $status `invited`, `active` or `suspended`
     * @param array<string, string> $roles  role ID => role name
     */
    public function __construct(
        public MembershipId $membershipId,
        public UserId $userId,
        public string $status,
        public ?DateTimeImmutable $joinedAt,
        public array $roles,
    ) {
    }
}
