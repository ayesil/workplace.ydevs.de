<?php

declare(strict_types=1);

namespace App\Shared\Application\Tenancy;

use App\Shared\Domain\Tenancy\TenantId;

/**
 * Records every bypass of tenant isolation with its reason. The Audit module
 * provides the audited implementation (S01-B29); until then it is logged.
 */
interface PlatformAccessRecorder
{
    public function record(string $reason, ?TenantId $tenant): void;
}
