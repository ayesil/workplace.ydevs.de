<?php

declare(strict_types=1);

namespace App\Platform\Application;

use App\Platform\Domain\BreakGlassGrant;

interface BreakGlassNotifier
{
    /** Tells every tenant owner that the platform operator has read access now. */
    public function started(BreakGlassGrant $grant): void;
}
