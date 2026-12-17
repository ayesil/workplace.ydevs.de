<?php

declare(strict_types=1);

namespace App\Platform\Application;

use App\Shared\Application\Problem\ProblemAware;
use RuntimeException;

final class BreakGlassReadOnly extends RuntimeException implements ProblemAware
{
    public static function create(): self
    {
        return new self('Break-glass access is read-only');
    }

    public function problemStatus(): int
    {
        return 403;
    }

    public function problemSlug(): string
    {
        return 'break-glass-read-only';
    }

    public function problemTitle(): string
    {
        return $this->getMessage();
    }
}
