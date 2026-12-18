<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Shared\Domain\Id\UserId;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Turns what the user typed into an account. The e-mail resolver ships with
 * Identity; the personnel-number resolver comes with Organisation (Step 03); this interface is the extension point for other modules.
 */
#[AutoconfigureTag]
interface LoginIdentifierResolver
{
    /**
     * Returns null when this resolver does not handle the identifier or when no
     * account matches. A personnel number needs $tenantSlug.
     */
    public function resolve(string $identifier, ?string $tenantSlug): ?UserId;
}
