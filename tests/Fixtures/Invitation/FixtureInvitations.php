<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Invitation;

use App\Tenant\Application\Invitation\InvitationPreview;
use App\Tenant\Application\Invitation\Invitations;
use SensitiveParameter;

/** The stubbed Step 03 contract (S02-B04): one known token. */
final class FixtureInvitations implements Invitations
{
    public const string TOKEN = 'fixture-invitation-token-0001';

    /** @var list<string> */
    public array $accepted = [];

    public function preview(string $token): ?InvitationPreview
    {
        return self::TOKEN === $token ? new InvitationPreview('muster', 'Muster GmbH', 'Anna Schmidt', 'lea.wagner@example.test') : null;
    }

    public function accept(string $token, string $displayName, #[SensitiveParameter] string $password): bool
    {
        if (self::TOKEN !== $token) {
            return false;
        }
        $this->accepted[] = $displayName;

        return true;
    }
}
