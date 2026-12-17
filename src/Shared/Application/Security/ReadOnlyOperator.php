<?php

declare(strict_types=1);

namespace App\Shared\Application\Security;

use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;

/**
 * A security user with break-glass access to one tenant (S01-B34): only
 * `*.*.view` permissions, every write is rejected.
 */
interface ReadOnlyOperator
{
    public function tenantId(): TenantId;

    public function operatorId(): UserId;

    public function grantId(): string;
}
