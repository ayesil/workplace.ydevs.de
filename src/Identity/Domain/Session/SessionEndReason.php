<?php

declare(strict_types=1);

namespace App\Identity\Domain\Session;

enum SessionEndReason: string
{
    case Logout = 'logout';
    case IdleTimeout = 'idle_timeout';
    case AbsoluteTimeout = 'absolute_timeout';
    case Revoked = 'revoked';
    case AccessLost = 'access_lost';
    case PasswordChanged = 'password_changed';
    case MfaFailed = 'mfa_failed';
    case TenantSwitched = 'tenant_switched';
}
