<?php

declare(strict_types=1);

namespace App\Shared\Application\Permission;

use InvalidArgumentException;

/**
 * A permission named `<module>.<resource>.<action>` (platform-kernel spec §2).
 * `administrative` marks permissions that count as an admin role for the
 * "MFA required for admins" policy (S01-B21).
 */
final readonly class PermissionDefinition
{
    public const string PATTERN = '/^[a-z][a-z0-9]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/';

    /**
     * @param list<RoleTemplate> $templates role templates that get this permission by default
     */
    public function __construct(
        public string $name,
        public string $description,
        public array $templates,
        public bool $administrative = false,
        /** A role with a scope (location, department, team) grants this permission inside the scope only (S03-B11). */
        public bool $scopable = false,
    ) {
        if (1 !== preg_match(self::PATTERN, $name) || \strlen($name) > 120) {
            throw new InvalidArgumentException(\sprintf('Permission "%s" must be named <module>.<resource>.<action>.', $name));
        }
    }

    public function module(): string
    {
        return explode('.', $this->name, 2)[0];
    }
}
