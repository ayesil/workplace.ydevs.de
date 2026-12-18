<?php

declare(strict_types=1);

namespace App\Tenant\Application\Api;

use App\Tenant\Application\Entitlement\EntitlementProblem;
use App\Tenant\Application\Entitlement\TenantEntitlements;

/** Module switches for the setup wizard of Organisation (S03-B13). */
final readonly class TenantModules
{
    public function __construct(private TenantEntitlements $entitlements)
    {
    }

    /**
     * Switches the modules on; already enabled and kernel modules are skipped.
     *
     * @param list<string> $modules
     *
     * @return int number of modules switched on
     *
     * @throws EntitlementProblem unknown module or a dependency that stays off
     */
    public function enable(array $modules): int
    {
        $enabled = array_column($this->entitlements->overview(), 'enabled', 'module');
        $changes = [];
        foreach ($modules as $key) {
            if (!\array_key_exists($key, $enabled)) {
                throw EntitlementProblem::unknownModule();
            }
            if (!$enabled[$key]) {
                $changes[$key] = true;
            }
        }
        if ([] !== $changes) {
            $this->entitlements->change($changes);
        }

        return \count($changes);
    }
}
