<?php

declare(strict_types=1);

namespace App\Tenant\Application\Login;

use App\Identity\Application\Api\SessionPolicy;
use App\Identity\Application\Api\SessionPolicyProvider;
use App\Shared\Domain\Tenancy\TenantId;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Returns the platform defaults (30 minutes idle, 12 hours absolute) until
 * tenant settings can change them (S01-B10).
 */
#[AsAlias(SessionPolicyProvider::class)]
final readonly class DefaultSessionPolicyProvider implements SessionPolicyProvider
{
    public function forTenant(TenantId $tenant): SessionPolicy
    {
        return new SessionPolicy();
    }
}
