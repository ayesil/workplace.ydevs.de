<?php

declare(strict_types=1);

namespace App\Organisation\Application\People;

use App\Organisation\Domain\Profile\ProfileData;
use App\Shared\Domain\Id\MembershipId;
use DateTimeImmutable;

/** One person in the users list: membership, account and profile together. */
final readonly class UserRow
{
    /**
     * @param array<string, string> $roles   role ID => name
     * @param list<string>          $teamIds
     */
    public function __construct(
        public MembershipId $membershipId,
        public string $displayName,
        public ?string $email,
        public string $status,
        public ?DateTimeImmutable $joinedAt,
        public array $roles,
        public ProfileData $profile,
        public array $teamIds,
    ) {
    }
}
