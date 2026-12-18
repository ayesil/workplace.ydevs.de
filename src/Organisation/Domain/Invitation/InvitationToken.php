<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Invitation;

use App\Shared\Domain\Tenancy\PlatformScoped;
use App\Shared\Domain\Tenancy\TenantId;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Hash of an invitation secret → tenant and invitation. The public accept
 * endpoint has no tenant yet, so this lookup table is platform-scoped and
 * holds no personal data; the invitation itself stays tenant-owned.
 */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_invitation_token')]
#[ORM\Index(name: 'idx_organisation_invitation_token_invitation', columns: ['invitation_id'])]
#[PlatformScoped(reason: 'The public invitation link has no tenant until the token is resolved; only hashes and IDs are stored.')]
class InvitationToken
{
    public const string KIND_LINK = 'link';

    public const string KIND_CODE = 'code';

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid')]
    private Uuid $invitationId;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 64)]
        private string $hash,
        TenantId $tenant,
        InvitationId $invitation,
        #[ORM\Column(length: 4)]
        private string $kind,
    ) {
        $this->tenantId = $tenant->uuid();
        $this->invitationId = $invitation->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function invitationId(): InvitationId
    {
        return InvitationId::fromUuid($this->invitationId);
    }

    public function kind(): string
    {
        return $this->kind;
    }
}
