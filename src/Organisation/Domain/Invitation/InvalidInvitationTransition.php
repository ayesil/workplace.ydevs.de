<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Invitation;

use DomainException;

final class InvalidInvitationTransition extends DomainException
{
    public static function from(InvitationStatus $status): self
    {
        return new self(\sprintf('An invitation in state "%s" cannot change.', $status->value));
    }
}
