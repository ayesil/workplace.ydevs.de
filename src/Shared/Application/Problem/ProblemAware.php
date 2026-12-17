<?php

declare(strict_types=1);

namespace App\Shared\Application\Problem;

/**
 * An application exception that knows its HTTP Problem Details: status and a
 * stable slug for the SPA. The message is never exposed.
 */
interface ProblemAware
{
    public function problemStatus(): int;

    public function problemSlug(): string;

    public function problemTitle(): string;
}
