<?php

declare(strict_types=1);

namespace App\Tenant\Application\Login;

use App\Identity\Application\Api\ActiveMembership;
use App\Identity\Application\Api\MembershipGate;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantRepository;
use App\Tenant\Domain\TenantSlug;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Only active memberships of active tenants may sign in (platform-kernel spec,
 * states). A suspended tenant looks like a wrong password.
 */
#[AsAlias(MembershipGate::class)]
final readonly class TenantMembershipGate implements MembershipGate
{
    public function __construct(
        private TenantRepository $tenants,
        private MembershipRepository $memberships,
        private TenantContext $tenantContext,
    ) {
    }

    public function activeMembership(UserId $user, ?string $tenantSlug): ?ActiveMembership
    {
        if (null !== $tenantSlug) {
            return $this->inTenant($user, $tenantSlug);
        }

        // Without a tenant login URL the account's tenants are not known yet,
        // so this one lookup has to cross tenants (ADR-0005, audited).
        $candidates = $this->tenantContext->runAsPlatform(
            'Sign-in: find the active memberships of the account',
            fn (): array => $this->memberships->activeForUser($user),
        );

        foreach ($candidates as $membership) {
            if (true === $this->tenants->find($membership->tenantId())?->isActive()) {
                return new ActiveMembership($membership->id(), $membership->tenantId());
            }
        }

        return null;
    }

    public function activeTenants(UserId $user): array
    {
        $memberships = $this->tenantContext->runAsPlatform(
            'Account security: find the tenants of the account',
            fn (): array => $this->memberships->activeForUser($user),
        );

        $tenants = [];
        foreach ($memberships as $membership) {
            if (true === $this->tenants->find($membership->tenantId())?->isActive()) {
                $tenants[] = $membership->tenantId();
            }
        }

        return $tenants;
    }

    public function activeMembershipIn(UserId $user, TenantId $tenant): ?ActiveMembership
    {
        if (true !== $this->tenants->find($tenant)?->isActive()) {
            return null;
        }

        $membership = $this->tenantContext->runAsTenant($tenant, fn (): ?Membership => $this->memberships->activeForUser($user)[0] ?? null);

        return null === $membership ? null : new ActiveMembership($membership->id(), $membership->tenantId());
    }

    public function isActive(MembershipId $membership, TenantId $tenant): bool
    {
        if (true !== $this->tenants->find($tenant)?->isActive()) {
            return false;
        }

        return $this->tenantContext->runAsTenant($tenant, function () use ($membership): bool {
            try {
                return $this->memberships->get($membership)->isActive();
            } catch (ResourceNotFound) {
                return false;
            }
        });
    }

    private function inTenant(UserId $user, string $tenantSlug): ?ActiveMembership
    {
        try {
            $tenant = $this->tenants->findBySlug(TenantSlug::fromString($tenantSlug));
        } catch (InvalidArgumentException) {
            return null;
        }

        if (!$tenant instanceof Tenant || !$tenant->isActive()) {
            return null;
        }

        $membership = $this->tenantContext->runAsTenant($tenant->id(), fn (): ?Membership => $this->memberships->activeForUser($user)[0] ?? null);

        return null === $membership ? null : new ActiveMembership($membership->id(), $membership->tenantId());
    }
}
