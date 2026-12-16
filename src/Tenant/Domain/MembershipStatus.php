<?php

declare(strict_types=1);

namespace App\Tenant\Domain;

/**
 * invited → active ⇄ suspended → removed (platform-kernel spec §5).
 */
enum MembershipStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Suspended = 'suspended';
    case Removed = 'removed';

    public function canBecome(self $next): bool
    {
        return match ($this) {
            self::Invited => \in_array($next, [self::Active, self::Removed], true),
            self::Active => \in_array($next, [self::Suspended, self::Removed], true),
            self::Suspended => \in_array($next, [self::Active, self::Removed], true),
            self::Removed => false,
        };
    }
}
