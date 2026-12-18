<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Login;

use App\Identity\Application\Api\LoginIdentifierResolver;
use App\Organisation\Domain\Profile\OrgProfile;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Application\Api\TenantDirectory;

/**
 * Sign-in with personnel number (S03-B09, I-01, I-72). A personnel number is
 * unique only inside one company, so it is resolved only in the tenant of the
 * login URL (or the remembered tenant); without a tenant it never matches.
 */
final readonly class PersonnelNumberResolver implements LoginIdentifierResolver
{
    public function __construct(
        private TenantDirectory $tenants,
        private OrgProfileRepository $profiles,
        private TenantContext $tenantContext,
    ) {
    }

    public function resolve(string $identifier, ?string $tenantSlug): ?UserId
    {
        if (null === $tenantSlug || str_contains($identifier, '@') || 1 !== preg_match(OrgProfile::PERSONNEL_NUMBER_PATTERN, $identifier)) {
            return null;
        }

        $tenant = $this->tenants->activeTenantId($tenantSlug);
        if (!$tenant instanceof TenantId) {
            return null;
        }

        return $this->tenantContext->runAsTenant($tenant, function () use ($identifier): ?UserId {
            $profile = $this->profiles->findByPersonnelNumber($identifier);

            return $profile instanceof OrgProfile ? $this->tenants->activeUserOf($profile->membershipId()) : null;
        });
    }
}
