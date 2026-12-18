<?php

declare(strict_types=1);

namespace App\Tenant\Application\Entitlement;

use App\Shared\Application\Problem\ProblemAware;
use App\Shared\Application\Problem\ProblemExtensions;
use RuntimeException;

final class EntitlementProblem extends RuntimeException implements ProblemAware, ProblemExtensions
{
    /**
     * @param array<string, scalar> $extensions
     */
    private function __construct(private readonly string $slug, string $title, private readonly array $extensions = [])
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

    /** Switching on needs the other module on first; `missing` names it. */
    public static function dependencyMissing(string $missing): self
    {
        return new self('module-dependency-missing', 'Another module must be switched on first', ['missing' => $missing]);
    }

    /** Switching off would break a module that needs this one; `requiredBy` names it. */
    public static function requiredBy(string $module): self
    {
        return new self('module-required', 'Another module needs this one', ['requiredBy' => $module]);
    }

    public function problemExtensions(): array
    {
        return $this->extensions;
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
