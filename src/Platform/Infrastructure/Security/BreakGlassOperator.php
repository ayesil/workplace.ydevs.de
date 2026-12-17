<?php

declare(strict_types=1);

namespace App\Platform\Infrastructure\Security;

use App\Shared\Application\Security\ReadOnlyOperator;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use Symfony\Component\Security\Core\User\UserInterface;

/** The security user of a break-glass session; IDs only. */
final readonly class BreakGlassOperator implements UserInterface, ReadOnlyOperator
{
    public function __construct(
        private string $grantId,
        private string $operatorId,
        private string $tenantId,
    ) {
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromString($this->tenantId);
    }

    public function operatorId(): UserId
    {
        return UserId::fromString($this->operatorId);
    }

    public function grantId(): string
    {
        return $this->grantId;
    }

    public function getRoles(): array
    {
        return ['ROLE_BREAK_GLASS'];
    }

    /**
     * @return non-empty-string
     */
    public function getUserIdentifier(): string
    {
        return 'break-glass:'.$this->grantId;
    }
}
