<?php

declare(strict_types=1);

namespace App\Shared\Application\Module;

/** Which modules the tenant of the current request may use (S01-B28). */
interface Entitlements
{
    public function isEnabled(string $module): bool;

    /**
     * @return list<string> sorted keys
     */
    public function enabledModules(): array;
}
