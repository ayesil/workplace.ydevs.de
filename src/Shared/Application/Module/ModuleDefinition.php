<?php

declare(strict_types=1);

namespace App\Shared\Application\Module;

use InvalidArgumentException;

/**
 * A product module that a tenant can switch on or off (S01-B28). Kernel
 * modules are always on. The key is also the first segment of the module's
 * permission names.
 */
final readonly class ModuleDefinition
{
    public function __construct(
        public string $key,
        public bool $kernel = false,
        /** @var list<string> modules that must be on for this one to work (S03-B12) */
        public array $dependencies = [],
    ) {
        if (1 !== preg_match('/^[a-z][a-z0-9]{1,39}$/', $key)) {
            throw new InvalidArgumentException(\sprintf('Module key "%s" must have 2 to 40 lowercase letters or digits.', $key));
        }
    }
}
