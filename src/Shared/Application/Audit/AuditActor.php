<?php

declare(strict_types=1);

namespace App\Shared\Application\Audit;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;

final readonly class AuditActor
{
    private function __construct(
        public AuditActorType $type,
        public ?UserId $userId = null,
        public ?MembershipId $membershipId = null,
    ) {
    }

    public static function member(UserId $user, ?MembershipId $membership): self
    {
        return new self(AuditActorType::Member, $user, $membership);
    }

    public static function anonymous(): self
    {
        return new self(AuditActorType::Anonymous);
    }

    public static function system(): self
    {
        return new self(AuditActorType::System);
    }

    public static function platformOperator(UserId $operator): self
    {
        return new self(AuditActorType::PlatformOperator, $operator);
    }
}
