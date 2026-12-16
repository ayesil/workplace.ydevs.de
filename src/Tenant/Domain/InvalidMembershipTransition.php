<?php

declare(strict_types=1);

namespace App\Tenant\Domain;

use DomainException;

final class InvalidMembershipTransition extends DomainException
{
    public static function between(MembershipStatus $from, MembershipStatus $to): self
    {
        return new self(\sprintf('A membership cannot change from "%s" to "%s".', $from->value, $to->value));
    }
}
