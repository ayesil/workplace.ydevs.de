<?php

declare(strict_types=1);

namespace App\Tenant\Application\Entitlement;

use App\Shared\Application\Problem\ProblemAware;
use RuntimeException;

final class EntitlementProblem extends RuntimeException implements ProblemAware
{
    private function __construct(private readonly string $slug, string $title)
    {
        parent::__construct($title);
    }

    public static function kernelModule(): self
    {
        return new self('kernel-module', 'Kernel modules cannot be switched off');
    }

    public static function unknownModule(): self
    {
        return new self('unknown-module', 'The module is not known');
    }

    public function problemStatus(): int
    {
        return 422;
    }

    public function problemSlug(): string
    {
        return $this->slug;
    }

    public function problemTitle(): string
    {
        return $this->getMessage();
    }
}
