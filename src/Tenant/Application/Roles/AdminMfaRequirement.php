<?php

declare(strict_types=1);

namespace App\Tenant\Application\Roles;

use App\Identity\Application\Api\MfaRequirement;
use App\Identity\Application\Api\SecurityPolicyProvider;
use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Role\RoleRepository;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * MFA is required when the tenant switched on "MFA required for admins" and
 * the member holds at least one administrative permission (S01-B21).
 */
#[AsAlias(MfaRequirement::class)]
final readonly class AdminMfaRequirement implements MfaRequirement
{
    public function __construct(
        private SecurityPolicyProvider $policies,
        private RoleRepository $roles,
        private PermissionRegistry $registry,
        private TenantContext $tenantContext,
    ) {
    }

    public function isRequired(MembershipId $membership, TenantId $tenant): bool
    {
        if (!$this->policies->forTenant($tenant)->mfaRequiredForAdmins) {
            return false;
        }

        $permissions = $this->tenantContext->runAsTenant($tenant, fn (): array => $this->roles->permissionsOf($membership));
        foreach ($permissions as $permission) {
            if ($this->registry->has($permission) && $this->registry->get($permission)->administrative) {
                return true;
            }
        }

        return false;
    }
}
