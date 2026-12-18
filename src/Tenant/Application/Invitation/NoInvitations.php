<?php

declare(strict_types=1);

namespace App\Tenant\Application\Invitation;

use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Until Step 03 there are no invitations: every token is unknown. */
#[AsAlias(Invitations::class)]
final readonly class NoInvitations implements Invitations
{
    public function preview(string $token): ?InvitationPreview
    {
        return null;
    }

    public function accept(string $token, string $displayName, #[SensitiveParameter] string $password): bool
    {
        return false;
    }
}
