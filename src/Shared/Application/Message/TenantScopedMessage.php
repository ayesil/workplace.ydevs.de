<?php

declare(strict_types=1);

namespace App\Shared\Application\Message;

/**
 * A message that works on tenant-owned data. It is stamped with the current
 * tenant when dispatched and handled inside that tenant's context (S01-B05).
 */
interface TenantScopedMessage
{
}
