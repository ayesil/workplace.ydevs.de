<?php

declare(strict_types=1);

namespace App\Shared\Application\Audit;

use App\Shared\Domain\Tenancy\TenantId;

/**
 * Appends to the tamper-evident audit log (S01-B29, S01-B30). The entry is
 * written in the caller's transaction, so it exists only if the change
 * commits. Without a running transaction the entry gets its own.
 */
interface AuditLog
{
    public const string PLATFORM = 'platform';

    /**
     * @param array<string, scalar|list<string>|null> $metadata keys must be allowed by the action
     * @param TenantId|self::PLATFORM|null            $chain    null: the tenant of the current context, or the platform chain without one
     * @param AuditActor|null                         $actor    null: the member of the current session, or the system
     */
    public function record(
        AuditAction $action,
        array $metadata = [],
        ?string $subjectType = null,
        ?string $subjectId = null,
        TenantId|string|null $chain = null,
        ?AuditActor $actor = null,
    ): void;
}
