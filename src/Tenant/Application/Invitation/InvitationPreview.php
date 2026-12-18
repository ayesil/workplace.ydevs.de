<?php

declare(strict_types=1);

namespace App\Tenant\Application\Invitation;

/** What the invite-accept screen may show before the account exists (S02-B04). */
final readonly class InvitationPreview
{
    public function __construct(
        public string $tenantSlug,
        public string $tenantName,
        public string $inviterName,
        public ?string $email,
        public ?string $personnelNumber = null,
    ) {
    }
}
