<?php

declare(strict_types=1);

namespace App\Tenant\Application\Invitation;

use SensitiveParameter;

/**
 * Contract between the invite-accept screen (Step 02) and the invitations of
 * Organisation (Step 03, S02-B04). Unknown, used and expired tokens all
 * return null, so the answer never reveals which case applies.
 */
interface Invitations
{
    public function preview(string $token): ?InvitationPreview;

    /**
     * Creates the account and an active membership, then ends the invitation.
     *
     * @return bool false for an unknown, used or expired token
     *
     * @throws InvitationRejected when the input breaks a rule (password policy)
     */
    public function accept(string $token, string $displayName, #[SensitiveParameter] string $password): bool;

    /**
     * Exchanges the short code of a QR card or a one-time code for a new
     * link token of the same invitation, inside the company of $tenantSlug.
     */
    public function tokenForCode(string $tenantSlug, #[SensitiveParameter] string $code): ?string;
}
