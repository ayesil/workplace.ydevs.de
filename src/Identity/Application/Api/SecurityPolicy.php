<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

/**
 * The security settings a tenant can change (platform-kernel spec, security
 * defaults): session timeouts, the breached-password check (on by default) and
 * MFA for administrators (off by default).
 */
final readonly class SecurityPolicy
{
    public function __construct(
        public SessionPolicy $session = new SessionPolicy(),
        public bool $breachedPasswordCheck = true,
        public bool $mfaRequiredForAdmins = false,
    ) {
    }
}
