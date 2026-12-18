<?php

declare(strict_types=1);

namespace App\Shared\Application\Permission;

/**
 * Answers for the member of the current request. Business code checks
 * permissions, never roles (S01-B25). Results are cached per request only.
 */
interface PermissionChecker
{
    public function isGranted(string $permission): bool;

    /**
     * @return list<string> sorted
     */
    public function granted(): array;

    /** Where the current member holds $permission: everywhere, in some scopes, or nowhere. */
    public function grant(string $permission): PermissionGrant;
}
